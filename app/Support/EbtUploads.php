<?php

namespace App\Support;

use Finfo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;

class EbtUploads
{
    public const int Limit = 2 * 1024 * 1024;

    public function __construct(private JpegOrientation $orientation) {}

    /** @return array{bytes:string,mime:string,width:?int,height:?int} */
    public function verify(?UploadedFile $file, ?int $expectedWidth, ?int $expectedHeight): array
    {
        if (! $file || ! $file->isValid()) {
            $error = $file?->getError();
            throw ValidationException::withMessages(['file' => __(match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'ebt.file_size',
                UPLOAD_ERR_PARTIAL => 'ebt.file_partial',
                default => 'ebt.file_required',
            })]);
        }
        $limit = min(self::Limit, (int) UploadedFile::getMaxFilesize());
        if ($file->getSize() > $limit) {
            throw ValidationException::withMessages(['file' => __('ebt.file_size')]);
        }
        $bytes = @file_get_contents($file->getPathname(), length: $limit + 1);
        if (! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages(['file' => __('ebt.file_corrupt')]);
        }
        if (strlen($bytes) > $limit) {
            throw ValidationException::withMessages(['file' => __('ebt.file_size')]);
        }
        $mime = (new Finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if ($mime === 'application/pdf' && $expectedWidth === null) {
            if (! self::validPdf($bytes)) {
                throw ValidationException::withMessages(['file' => __('ebt.file_corrupt')]);
            }

            return ['bytes' => $bytes, 'mime' => $mime, 'width' => null, 'height' => null];
        }
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages(['file' => __($expectedWidth ? 'ebt.file_image_type' : 'ebt.file_document_type')]);
        }

        return $this->cleanImage($bytes, $mime, $expectedWidth, $expectedHeight);
    }

    public function store(int $applicationId, string $bytes): string
    {
        $path = 'ebt/'.$applicationId.'/'.Str::uuid().'.enc';
        try {
            if (Storage::disk('admission_documents')->put($path, Crypt::encryptString($bytes))) {
                return $path;
            }
        } catch (FilesystemException) {
            throw ValidationException::withMessages(['file' => __('ebt.file_storage_failed')]);
        }

        throw ValidationException::withMessages(['file' => __('ebt.file_storage_failed')]);
    }

    public function discard(string $path): void
    {
        try {
            Storage::disk('admission_documents')->delete($path);
        } catch (FilesystemException) {
            // A failed cleanup leaves an encrypted file with no database link.
        }
    }

    public function read(string $path, string $checksum): ?string
    {
        try {
            $encrypted = Storage::disk('admission_documents')->get($path);
            if (! is_string($encrypted)) {
                return null;
            }
            $bytes = Crypt::decryptString($encrypted);
        } catch (DecryptException|FilesystemException) {
            return null;
        }

        return hash_equals($checksum, hash('sha256', $bytes)) ? $bytes : null;
    }

    /** @return array{bytes:string,mime:string,width:int,height:int} */
    private function cleanImage(string $bytes, string $mime, ?int $expectedWidth, ?int $expectedHeight): array
    {
        $size = @getimagesizefromstring($bytes);
        if (! $size || $size['mime'] !== $mime || $size[0] < 1 || $size[1] < 1
            || $size[0] > 7000 || $size[1] > 7000 || $size[0] * $size[1] > 16_000_000) {
            throw ValidationException::withMessages(['file' => __('ebt.file_corrupt')]);
        }
        $orientation = $mime === 'image/jpeg' ? $this->orientation->read($bytes) : 1;
        [$width, $height] = $orientation >= 5 ? [$size[1], $size[0]] : [$size[0], $size[1]];
        if ($expectedWidth !== null && ($width !== $expectedWidth || $height !== $expectedHeight)) {
            throw ValidationException::withMessages(['file' => __('ebt.file_dimensions', [
                'width' => $expectedWidth, 'height' => $expectedHeight, 'actual_width' => $width, 'actual_height' => $height,
            ])]);
        }
        $image = @imagecreatefromstring($bytes);
        $image = $image ? $this->orientation->apply($image, $orientation) : false;
        if (! $image || imagesx($image) !== $width || imagesy($image) !== $height) {
            throw ValidationException::withMessages(['file' => __('ebt.file_corrupt')]);
        }
        if ($mime !== 'image/jpeg') {
            imagesavealpha($image, true);
        }
        ob_start();
        try {
            $encoded = match ($mime) {
                'image/jpeg' => @imagejpeg($image, quality: 90),
                'image/png' => @imagepng($image),
                'image/webp' => @imagewebp($image, quality: 90),
            };
            $clean = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $encoded || ! is_string($clean) || $clean === '') {
            throw ValidationException::withMessages(['file' => __('ebt.file_corrupt')]);
        }
        if (strlen($clean) > self::Limit) {
            throw ValidationException::withMessages(['file' => __('ebt.file_size')]);
        }

        return ['bytes' => $clean, 'mime' => $mime, 'width' => $width, 'height' => $height];
    }

    public static function validPdf(string $bytes): bool
    {
        if (! preg_match('/^%PDF-(?:1\.[0-7]|2\.0)(?:\r\n|\r|\n)/', $bytes)
            || ! preg_match('/startxref[\r\n \t]+([0-9]{1,10})[\r\n \t]+%%EOF[\r\n \t]*\z/', substr($bytes, -1024), $match)) {
            return false;
        }
        $offset = (int) $match[1];
        if ($offset <= 0 || $offset >= strlen($bytes)) {
            return false;
        }

        return preg_match('/^(?:xref(?:\r|\n)|[0-9]+[ \t]+[0-9]+[ \t]+obj\b)/', substr($bytes, $offset, 80)) === 1;
    }
}
