<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FilesystemException;
use RuntimeException;
use SQLite3;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class OperationsBackup
{
    private const array DatabaseEntries = ['sqlite' => 'db/database.sqlite', 'mysql' => 'db/database.sql',
        'mariadb' => 'db/database.sql', 'pgsql' => 'db/database.pgcustom'];

    private const array MediaDisks = ['admission_documents', 'portal_media', 'local', 'public'];

    private const string IsolateRestoredData = <<<'SQL'
        BEGIN;
        DELETE FROM sessions;
        DELETE FROM password_reset_tokens;
        DELETE FROM cache;
        DELETE FROM cache_locks;
        DELETE FROM jobs;
        UPDATE account_api_tokens SET revoked_at = CURRENT_TIMESTAMP WHERE revoked_at IS NULL;
        UPDATE notification_deliveries SET status = 'uncertain', failure_code = 'restored_snapshot' WHERE status IN ('sending', 'queued');
        UPDATE operation_backups SET status = 'failed', failure_code = 'restored_snapshot' WHERE status IN ('running', 'queued');
        COMMIT;
        SQL;

    public const array FailureCodes = ['backup_key_required', 'missing_file', 'database_snapshot', 'database_changed', 'unsupported_driver',
        'archive_io', 'archive_authentication', 'archive_manifest', 'archive_timeout'];

    public function __construct(private BackupEnvelope $envelope, private OperationSignals $signals) {}

    public function queue(?User $actor = null, ?string $scheduleDate = null, bool $retryFailed = false): string
    {
        $id = (string) Str::ulid();
        $table = DB::table('operation_backups');
        $table->insertOrIgnore(['id' => $id, 'operator_id' => $actor?->id, 'schedule_date' => $scheduleDate,
            'status' => 'queued', 'created_at' => now(), 'updated_at' => now()]);

        if ($scheduleDate === null) {
            return $id;
        }

        $scheduled = $table->where('schedule_date', $scheduleDate);
        if ($retryFailed) {
            (clone $scheduled)->where('status', 'failed')->update([
                'status' => 'queued', 'failure_code' => null, 'started_at' => null, 'finished_at' => null, 'updated_at' => now(),
            ]);
        }

        return $scheduled->value('id');
    }

    public function work(): ?string
    {
        return Cache::lock('operations-backup-worker', 1800)->get(function (): ?string {
            $task = DB::table('operation_backups')->where('status', 'queued')->orderBy('created_at')->orderBy('id')->first();
            if (! $task) {
                return null;
            }
            $row = DB::table('operation_backups')->where('id', $task->id);
            $connection = DB::connection();
            $driver = $connection->getDriverName();
            $row->update(['status' => 'running', 'driver' => $driver, 'started_at' => now(), 'updated_at' => now()]);
            $workspace = $this->root().'/work/'.$task->id;
            try {
                if (! $this->envelope->configured()) {
                    throw new RuntimeException('backup_key_required');
                }
                File::ensureDirectoryExists($workspace, 0700);
                $entries = $this->capture($connection, $driver, $workspace);
                $sealed = $workspace.'/sealed.smtbackup';
                $this->envelope->seal($workspace.'/archive.zip', $sealed);
                File::ensureDirectoryExists($this->root().'/backups', 0700);
                $target = $this->artifact($task->id);
                if (! rename($sealed, $target)) {
                    throw new RuntimeException('archive_io');
                }
                $row->update(['status' => 'ready', 'byte_count' => filesize($target), 'file_count' => count($entries) - 1,
                    'checksum' => hash_file('sha256', $target), 'finished_at' => now(), 'updated_at' => now()]);
            } catch (Throwable $exception) {
                $reason = in_array($exception->getMessage(), self::FailureCodes, true) ? $exception->getMessage() : 'archive_io';
                $row->update(['status' => 'failed', 'failure_code' => $reason, 'finished_at' => now(), 'updated_at' => now()]);
                $this->signals->record('backup_failure', $task->id);
            } finally {
                File::deleteDirectory($workspace);
            }

            return $task->id;
        }) ?: null;
    }

    public function restore(string $artifact, string $name): string
    {
        if (! preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/D', $name)) {
            throw new RuntimeException('archive_manifest');
        }
        $destination = $this->root().'/restores/'.$name;
        File::ensureDirectoryExists(dirname($destination), 0700);
        if (file_exists($destination) || is_link($destination)) {
            throw new RuntimeException('restore_exists');
        }
        $workspace = dirname($destination).'/.preparing-'.Str::ulid();
        File::ensureDirectoryExists($workspace, 0700);
        try {
            $zipPath = $workspace.'/archive.zip';
            $this->envelope->open($artifact, $zipPath);
            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
                throw new RuntimeException('archive_manifest');
            }
            $restored = $workspace.'/data';
            try {
                $this->extract($zip, $restored);
            } finally {
                $zip->close();
            }
            $published = false;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                if (file_exists($destination) || is_link($destination)) {
                    break;
                }
                if (@rename($restored, $destination)) {
                    $published = true;
                    break;
                }
                usleep(100_000);
            }
            if (! $published && PHP_OS_FAMILY === 'Windows' && @mkdir($destination, 0700)) {
                try {
                    $published = File::copyDirectory($restored, $destination);
                } finally {
                    if (! $published) {
                        File::deleteDirectory($destination);
                    }
                }
            }
            if (! $published) {
                throw new RuntimeException('restore_exists');
            }

            return $destination;
        } finally {
            File::deleteDirectory($workspace);
        }
    }

    public function artifact(string $id): string
    {
        if (! Str::isUlid($id)) {
            throw new RuntimeException('archive_manifest');
        }

        return $this->root().'/backups/'.$id.'.smtbackup';
    }

    public function retire(string $id, string $state = 'deleted'): bool
    {
        return DB::transaction(function () use ($id, $state): bool {
            $record = DB::table('operation_backups')->where('status', 'ready')->lockForUpdate()->find($id);
            if (! $record) {
                return false;
            }
            $file = $this->artifact($record->id);
            if (is_file($file) && ! @unlink($file)) {
                throw new RuntimeException('archive_io');
            }
            DB::table('operation_backups')->where('id', $id)->update(['status' => $state, 'updated_at' => now()]);

            return true;
        }, 3);
    }

    public function expire(): int
    {
        $days = max(1, (int) config('operations.retention_days'));
        $expired = DB::table('operation_backups')->where('status', 'ready')->where('finished_at', '<', now()->subDays($days))
            ->orderBy('finished_at')->limit(20)->pluck('id');
        foreach ($expired as $id) {
            $this->retire($id, 'expired');
        }

        return $expired->count();
    }

    private function capture(Connection $connection, string $driver, string $workspace): array
    {
        $dbEntry = self::DatabaseEntries[$driver] ?? throw new RuntimeException('unsupported_driver');
        $snapshot = $workspace.'/database';
        $copy = function () use ($connection, $driver, $snapshot, $workspace, $dbEntry): array {
            $files = $this->media();
            $this->database($connection, $driver, $snapshot);
            $zip = new ZipArchive;
            if ($zip->open($workspace.'/archive.zip', ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('archive_io');
            }
            $entries = [$dbEntry => hash_file('sha256', $snapshot)];
            try {
                if (! $zip->addFile($snapshot, $dbEntry)) {
                    throw new RuntimeException('archive_io');
                }
                $index = 0;
                foreach ($files as $entry => [$disk, $key]) {
                    $target = $workspace.'/media-'.++$index;
                    try {
                        $source = Storage::disk($disk)->readStream($key);
                    } catch (FilesystemException) {
                        throw new RuntimeException('missing_file');
                    }
                    if (! is_resource($source)) {
                        throw new RuntimeException('missing_file');
                    }
                    try {
                        $this->copy($source, $target);
                    } finally {
                        fclose($source);
                    }
                    $entries[$entry] = hash_file('sha256', $target);
                    if (! $zip->addFile($target, $entry)) {
                        throw new RuntimeException('archive_io');
                    }
                }
                if ($files !== $this->media()) {
                    throw new RuntimeException('database_changed');
                }
                if (! $zip->addFromString('manifest.json', json_encode([
                    'format' => 1, 'driver' => $driver, 'captured_at' => now()->toAtomString(), 'entries' => $entries,
                ], JSON_THROW_ON_ERROR))) {
                    throw new RuntimeException('archive_io');
                }
            } finally {
                $valid = @$zip->close();
            }
            if (! $valid) {
                throw new RuntimeException('archive_io');
            }

            return $entries;
        };

        return $driver === 'sqlite' ? $connection->transaction($copy, 1) : $copy();
    }

    private function media(): array
    {
        $paths = [
            'admission_documents' => DB::table('application_documents')->pluck('storage_key')->all(),
            'portal_media' => DB::table('portal_assets')->pluck('storage_key')->all(),
            'local' => [...DB::table('certificates')->whereNotNull('pdf_storage_key')->pluck('pdf_storage_key')->all(),
                ...DB::table('users')->whereNotNull('profile_photo_path')->pluck('profile_photo_path')->all(),
                ...Storage::disk('local')->allFiles('certificates/generated')],
            'public' => array_diff(Storage::disk('public')->allFiles(), ['.gitignore']),
        ];
        $entries = [];
        foreach ($paths as $disk => $keys) {
            foreach (array_unique($keys) as $key) {
                if (! $this->safePath($key)) {
                    throw new RuntimeException('archive_manifest');
                }
                $entries['media/'.$disk.'/'.$key] = [$disk, $key];
            }
        }
        ksort($entries);

        return $entries;
    }

    private function database(Connection $connection, string $driver, string $location): void
    {
        if ($driver === 'sqlite') {
            if (! is_file($connection->getDatabaseName())) {
                throw new RuntimeException('database_snapshot');
            }
            $source = new SQLite3($connection->getDatabaseName(), SQLITE3_OPEN_READONLY);
            $destination = new SQLite3($location);
            try {
                $source->busyTimeout(5000);
                if (! $source->backup($destination) || $destination->querySingle('PRAGMA quick_check') !== 'ok') {
                    throw new RuntimeException('database_snapshot');
                }
            } finally {
                $destination->close();
                $source->close();
            }

            return;
        }
        $settings = $connection->getConfig();
        $host = $settings['host'] ?? '127.0.0.1';
        if (! is_string($host) || ! preg_match('/^[a-zA-Z0-9.:\-]+$/D', $host)) {
            throw new RuntimeException('database_snapshot');
        }
        $database = $connection->getDatabaseName();
        if (! preg_match('/^[a-zA-Z0-9_][a-zA-Z0-9_.-]*$/D', $database)) {
            throw new RuntimeException('database_snapshot');
        }
        $finder = new ExecutableFinder;
        if ($driver === 'pgsql') {
            $program = config('operations.postgres_dump') ?: $finder->find('pg_dump');
            $command = [$program, '--format=custom', '--no-password', '--file='.$location, '--host='.$host,
                '--port='.(int) ($settings['port'] ?? 5432), '--username='.$settings['username'], '--dbname='.$database];
            $environment = ['PGPASSWORD' => $settings['password'] ?? '', 'PGSSLMODE' => $settings['sslmode'] ?? 'prefer'];
        } else {
            $unsupportedTables = $connection->table('information_schema.TABLES')->where('TABLE_SCHEMA', $database)
                ->where('TABLE_TYPE', 'BASE TABLE')->where('ENGINE', '!=', 'InnoDB')->exists();
            if ($unsupportedTables) {
                throw new RuntimeException('database_snapshot');
            }
            $program = config('operations.mysql_dump') ?: ((($driver === 'mariadb' ? $finder->find('mariadb-dump') : null)) ?? $finder->find('mysqldump'));
            $password = str_replace(['\\', '"', "\r", "\n", "\t"], ['\\\\', '\\"', '\r', '\n', '\t'], (string) ($settings['password'] ?? ''));
            $credentials = dirname($location).'/mysql-client.cnf';
            if (file_put_contents($credentials, "[client]\npassword=\"".$password."\"\n") === false) {
                throw new RuntimeException('database_snapshot');
            }
            $command = [$program, '--defaults-file='.$credentials, '--single-transaction', '--quick', '--skip-lock-tables',
                '--hex-blob', '--routines', '--triggers', '--events', '--no-tablespaces', '--result-file='.$location,
                '--host='.$host, '--port='.(int) ($settings['port'] ?? 3306), '--user='.$settings['username']];
            if (! empty($settings['unix_socket'])) {
                $command[] = '--socket='.$settings['unix_socket'];
            }
            $command[] = $database;
            $environment = ['MYSQL_PWD' => false];
        }
        if (! $program) {
            throw new RuntimeException('database_snapshot');
        }
        $child = new Process($command, env: $environment, timeout: 300);
        if ($child->disableOutput()->run() !== 0 || ! is_file($location) || filesize($location) === 0) {
            throw new RuntimeException('database_snapshot');
        }
    }

    private function extract(ZipArchive $zip, string $directory): void
    {
        $raw = $zip->getFromName('manifest.json', 8_388_608);
        $manifest = is_string($raw) ? json_decode($raw, true) : null;
        $driver = $manifest['driver'] ?? '';
        $database = self::DatabaseEntries[$driver] ?? '';
        $entries = $manifest['entries'] ?? null;
        if (($manifest['format'] ?? null) !== 1 || ! is_array($entries) || ! isset($entries[$database]) || $zip->numFiles !== count($entries) + 1) {
            throw new RuntimeException('archive_manifest');
        }
        foreach ($entries as $path => $digest) {
            if (! is_string($path) || ! $this->safePath($path) || ! is_string($digest) || ! preg_match('/^[a-f0-9]{64}$/D', $digest)
                || ($path !== $database && (! preg_match('#^media/([^/]+)/.+$#D', $path, $parts) || ! in_array($parts[1], self::MediaDisks, true)))) {
                throw new RuntimeException('archive_manifest');
            }
            $bytes = $zip->getStream($path);
            if (! is_resource($bytes)) {
                throw new RuntimeException('archive_manifest');
            }
            $target = $directory.'/'.$path;
            File::ensureDirectoryExists(dirname($target), 0700);
            try {
                $this->copy($bytes, $target);
            } finally {
                fclose($bytes);
            }
            if (! hash_equals($digest, hash_file('sha256', $target))) {
                throw new RuntimeException('archive_manifest');
            }
        }
        File::put($directory.'/manifest.json', $raw);
        if ($driver === 'sqlite') {
            $this->quarantine($directory.'/'.$database);
        } elseif (file_put_contents($directory.'/db/restore-safety.sql', self::IsolateRestoredData.PHP_EOL) === false) {
            throw new RuntimeException('archive_io');
        }
    }

    private function quarantine(string $database): void
    {
        $copy = new SQLite3($database, SQLITE3_OPEN_READWRITE);
        $copy->enableExceptions(true);
        try {
            if ($copy->querySingle('PRAGMA quick_check') !== 'ok' || $copy->querySingle('PRAGMA foreign_key_check') !== null) {
                throw new RuntimeException('database_snapshot');
            }
            $copy->exec(self::IsolateRestoredData);
        } finally {
            $copy->close();
        }
    }

    private function copy($input, string $location): void
    {
        $output = @fopen($location, 'xb');
        if (! $output) {
            throw new RuntimeException('archive_io');
        }
        try {
            if (stream_copy_to_stream($input, $output) === false || ! fflush($output)) {
                throw new RuntimeException('archive_io');
            }
        } finally {
            fclose($output);
        }
    }

    private function safePath(string $value): bool
    {
        return preg_match('#^[A-Za-z0-9][A-Za-z0-9._/-]*$#D', $value) === 1
            && count(array_intersect(explode('/', $value), ['.', '..', ''])) === 0;
    }

    private function root(): string
    {
        return rtrim(config('operations.root'), '\\/');
    }
}
