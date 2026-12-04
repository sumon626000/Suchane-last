<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToWriteFile;
use League\MimeTypeDetection\FinfoMimeTypeDetector;

/**
 * Stores files in the application database so uploads survive on hosts whose
 * local disk is reset on every release. Contents are base64 encoded text so the
 * same table works on PostgreSQL, MySQL and SQLite without binary bindings.
 */
class DatabaseFilesystemAdapter implements FilesystemAdapter
{
    private FinfoMimeTypeDetector $mimeTypes;

    public function __construct(private ConnectionInterface $connection, private string $disk)
    {
        $this->mimeTypes = new FinfoMimeTypeDetector;
    }

    private function query(): Builder
    {
        return $this->connection->table('stored_files')->where('disk', $this->disk);
    }

    private function normalize(string $path): string
    {
        return trim(str_replace('\\', '/', $path), '/');
    }

    private function row(string $path): ?object
    {
        return $this->query()->where('path', $this->normalize($path))->first();
    }

    public function fileExists(string $path): bool
    {
        return $this->query()->where('path', $this->normalize($path))->exists();
    }

    public function directoryExists(string $path): bool
    {
        $prefix = $this->normalize($path);

        return $prefix === '' || $this->query()->where('path', 'like', $this->escapeLike($prefix).'/%')->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $path = $this->normalize($path);
        if ($path === '') {
            throw UnableToWriteFile::atLocation($path, 'Empty path.');
        }
        $this->connection->table('stored_files')->upsert([[
            'disk' => $this->disk,
            'path' => $path,
            'contents' => base64_encode($contents),
            'mime_type' => $this->mimeTypes->detectMimeType($path, $contents),
            'size' => strlen($contents),
            'visibility' => $config->get('visibility', 'private'),
            'updated_at' => now(),
        ]], ['disk', 'path'], ['contents', 'mime_type', 'size', 'visibility', 'updated_at']);
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $data = stream_get_contents($contents);
        if ($data === false) {
            throw UnableToWriteFile::atLocation($path, 'Could not read the stream.');
        }
        $this->write($path, $data, $config);
    }

    public function read(string $path): string
    {
        $row = $this->row($path);
        if (! $row) {
            throw UnableToReadFile::fromLocation($path, 'File not found.');
        }
        $decoded = base64_decode($row->contents, true);
        if ($decoded === false) {
            throw UnableToReadFile::fromLocation($path, 'Stored contents are corrupt.');
        }

        return $decoded;
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $this->query()->where('path', $this->normalize($path))->delete();
    }

    public function deleteDirectory(string $path): void
    {
        $prefix = $this->normalize($path);
        $query = $this->query();
        if ($prefix !== '') {
            $query->where('path', 'like', $this->escapeLike($prefix).'/%');
        }
        $query->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Directories are implicit.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        $this->query()->where('path', $this->normalize($path))->update(['visibility' => $visibility]);
    }

    public function visibility(string $path): FileAttributes
    {
        return $this->attributes($path, 'visibility');
    }

    public function mimeType(string $path): FileAttributes
    {
        $attributes = $this->attributes($path, 'mimeType');
        if ($attributes->mimeType() === null) {
            throw UnableToRetrieveMetadata::mimeType($path);
        }

        return $attributes;
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->attributes($path, 'lastModified');
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->attributes($path, 'fileSize');
    }

    private function attributes(string $path, string $type): FileAttributes
    {
        $row = $this->query()->where('path', $this->normalize($path))
            ->first(['path', 'mime_type', 'size', 'visibility', 'updated_at']);
        if (! $row) {
            throw UnableToRetrieveMetadata::create($path, $type, 'File not found.');
        }

        return $this->toAttributes($row);
    }

    private function toAttributes(object $row): FileAttributes
    {
        return new FileAttributes($row->path, (int) $row->size, $row->visibility, strtotime((string) $row->updated_at) ?: null, $row->mime_type);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = $this->normalize($path);
        $query = $this->query()->orderBy('path');
        if ($prefix !== '') {
            $query->where('path', 'like', $this->escapeLike($prefix).'/%');
        }
        $directories = [];
        foreach ($query->cursor(['path', 'mime_type', 'size', 'visibility', 'updated_at']) as $row) {
            $relative = $prefix === '' ? $row->path : substr($row->path, strlen($prefix) + 1);
            $segments = explode('/', $relative);
            array_pop($segments);
            $base = $prefix;
            foreach ($segments as $index => $segment) {
                $base = $base === '' ? $segment : $base.'/'.$segment;
                if (! $deep && $index > 0) {
                    break;
                }
                if (! isset($directories[$base])) {
                    $directories[$base] = true;
                    yield new DirectoryAttributes($base);
                }
            }
            if ($deep || $segments === []) {
                yield $this->toAttributes($row);
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $this->copy($source, $destination, $config);
            $this->delete($source);
        } catch (\Throwable $exception) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $exception);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        try {
            $this->write($destination, $this->read($source), $config);
        } catch (\Throwable $exception) {
            throw UnableToCopyFile::fromLocationTo($source, $destination, $exception);
        }
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
