<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use stdClass;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class CertificatePdf
{
    public function __construct(private TrainingCertificates $certificates, private QrCode $qr) {}

    public function upload(UploadedFile $file): string
    {
        $limit = min(10 * 1024 * 1024, UploadedFile::getMaxFilesize());
        if (! $file->isValid() || $file->getSize() > $limit
            || $file->getMimeType() !== 'application/pdf') {
            throw ValidationException::withMessages(['pdf_file' => __('certificates.invalid_pdf')]);
        }
        $bytes = @file_get_contents($file->getPathname(), length: $limit + 1);
        if (! is_string($bytes) || strlen($bytes) > $limit || ! EbtUploads::validPdf($bytes)) {
            throw ValidationException::withMessages(['pdf_file' => __('certificates.invalid_pdf')]);
        }
        $key = 'certificates/uploaded/'.Str::uuid().'.enc';
        if (! Storage::disk('local')->put($key, Crypt::encryptString($bytes))) {
            throw ValidationException::withMessages(['pdf_file' => __('certificates.pdf_unavailable')]);
        }

        return $key;
    }

    public function content(stdClass $certificate): string
    {
        if ($certificate->pdf_storage_key && ($pdf = $this->read($certificate->pdf_storage_key))) {
            return $pdf;
        }
        $locale = app()->getLocale() === 'en' ? 'en' : 'bn';
        $key = 'certificates/generated/'.$certificate->id.'-'.$locale.'.enc';

        return Cache::lock('certificate-pdf-'.$certificate->id.'-'.$locale, 30)->block(5, function () use ($certificate, $key, $locale): string {
            if ($ready = $this->read($key)) {
                return $ready;
            }
            $pdf = $this->render($certificate, $locale);
            Storage::disk('local')->put($key, Crypt::encryptString($pdf));

            return $pdf;
        });
    }

    private function read(string $key): ?string
    {
        $encrypted = Storage::disk('local')->get($key);
        if (! is_string($encrypted)) {
            return null;
        }
        try {
            $pdf = Crypt::decryptString($encrypted);

            return EbtUploads::validPdf($pdf) ? $pdf : null;
        } catch (DecryptException) {
            return null;
        }
    }

    private function render(stdClass $certificate, string $locale): string
    {
        $finder = new ExecutableFinder;
        $localChrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        $binary = config('services.certificate_pdf.chromium')
            ?: (is_file($localChrome) ? $localChrome : ($finder->find('chromium') ?? $finder->find('google-chrome')));
        if (! $binary) {
            throw new RuntimeException('Certificate renderer unavailable.');
        }
        $directory = storage_path('app/private/certificates/render-'.Str::uuid());
        File::ensureDirectoryExists($directory, 0700);
        $html = $directory.'/print.html';
        $pdf = $directory.'/certificate.pdf';
        try {
            file_put_contents($html, view('certificates.pdf', [
                'certificate' => $certificate, 'info' => $this->certificates->info($certificate), 'locale' => $locale,
                'verification' => $this->certificates->link($certificate),
                'logo' => base64_encode(file_get_contents(public_path('images/logo-suchana.jpg'))),
                'partner' => base64_encode(file_get_contents(public_path('images/logo-sfdb.jpg'))),
                'qr' => base64_encode($this->qr->png($this->certificates->link($certificate))),
                'font' => base64_encode(file_get_contents(public_path('fonts/hind-siliguri/HindSiliguri-Regular.ttf'))),
            ])->render());
            $fileUrl = 'file://'.(DIRECTORY_SEPARATOR === '\\' ? '/' : '').str_replace(['\\', ' '], ['/', '%20'], $html);
            $runner = new Process([$binary, '--headless', '--disable-gpu', '--disable-background-networking', '--disable-extensions',
                '--disable-component-update', '--no-first-run', '--no-pdf-header-footer', '--user-data-dir='.$directory.'/profile',
                '--print-to-pdf='.$pdf, $fileUrl], timeout: 20);
            $runner->run();
            $content = $runner->isSuccessful() && is_file($pdf) ? file_get_contents($pdf) : false;
            if (! is_string($content) || ! EbtUploads::validPdf($content)) {
                throw new RuntimeException('Certificate renderer did not produce a PDF.');
            }

            return $content;
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
