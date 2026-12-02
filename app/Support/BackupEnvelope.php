<?php

namespace App\Support;

use RuntimeException;

class BackupEnvelope
{
    private const string Header = "SMTBACKUP\x01";

    private const int BlockSize = 1_048_576;

    public function seal(string $from, string $to): void
    {
        $this->streams($from, $to, function ($input, $output): void {
            [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key());
            $this->write($output, self::Header.$header);
            do {
                $chunk = fread($input, self::BlockSize);
                if ($chunk === false) {
                    throw new RuntimeException('archive_io');
                }
                if ($chunk !== '') {
                    $encrypted = sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, self::Header);
                    $this->write($output, pack('N', strlen($encrypted)).$encrypted);
                }
            } while (! feof($input));
            $last = sodium_crypto_secretstream_xchacha20poly1305_push($state, '', self::Header, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
            $this->write($output, pack('N', strlen($last)).$last);
        });
    }

    public function open(string $from, string $to): void
    {
        $this->streams($from, $to, function ($input, $output): void {
            if ($this->read($input, strlen(self::Header)) !== self::Header) {
                throw new RuntimeException('archive_authentication');
            }
            $header = $this->read($input, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->key());
            $overhead = SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
            while (! feof($input)) {
                $bytes = unpack('Nsize', $this->read($input, 4))['size'];
                if ($bytes < $overhead || $bytes > self::BlockSize + $overhead) {
                    break;
                }
                $record = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $this->read($input, $bytes), self::Header);
                if (! $record) {
                    break;
                }
                [$plain, $tag] = $record;
                if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    if ($plain === '' && fread($input, 1) === '' && feof($input)) {
                        return;
                    }
                    break;
                }
                if ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE) {
                    break;
                }
                $this->write($output, $plain);
            }

            throw new RuntimeException('archive_authentication');
        });
    }

    public function configured(): bool
    {
        try {
            $this->key();

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    private function key(): string
    {
        if (! extension_loaded('sodium')) {
            throw new RuntimeException('backup_key_required');
        }
        $configured = config('operations.key');
        if (is_string($configured) && $configured !== '') {
            $key = base64_decode($configured, true);
            if ($key !== false && strlen($key) === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
                return $key;
            }
            throw new RuntimeException('backup_key_required');
        }
        $applicationKey = config('app.key');
        if (app()->isProduction() || ! is_string($applicationKey) || strlen($applicationKey) < 16) {
            throw new RuntimeException('backup_key_required');
        }

        return hash_hkdf('sha256', $applicationKey, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES, 'suchana/local-backup/v1');
    }

    private function streams(string $from, string $to, callable $action): void
    {
        if (! extension_loaded('sodium')) {
            throw new RuntimeException('backup_key_required');
        }
        $input = @fopen($from, 'rb');
        if (! $input) {
            throw new RuntimeException('archive_io');
        }
        try {
            $output = @fopen($to, 'xb');
            if (! $output) {
                throw new RuntimeException('archive_io');
            }
            try {
                $action($input, $output);
                if (! fflush($output)) {
                    throw new RuntimeException('archive_io');
                }
            } finally {
                fclose($output);
            }
        } finally {
            fclose($input);
        }
    }

    private function write($output, string $bytes): void
    {
        if (fwrite($output, $bytes) !== strlen($bytes)) {
            throw new RuntimeException('archive_io');
        }
    }

    private function read($input, int $bytes): string
    {
        $value = '';
        while (strlen($value) < $bytes) {
            $chunk = fread($input, $bytes - strlen($value));
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('archive_authentication');
            }
            $value .= $chunk;
        }

        return $value;
    }
}
