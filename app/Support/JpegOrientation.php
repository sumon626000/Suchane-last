<?php

namespace App\Support;

use GdImage;

class JpegOrientation
{
    public function read(string $bytes): int
    {
        if (! str_starts_with($bytes, "\xFF\xD8")) {
            return 1;
        }
        $length = strlen($bytes);
        $offset = 2;
        while ($offset + 4 <= $length && $bytes[$offset] === "\xFF") {
            $marker = ord($bytes[$offset + 1]);
            if ($marker === 0xFF) {
                $offset++;

                continue;
            }
            if ($marker === 0xDA || $marker === 0xD9) {
                break;
            }
            $segment = unpack('nsize', substr($bytes, $offset + 2, 2))['size'];
            if ($segment < 2 || $offset + 2 + $segment > $length) {
                break;
            }
            if ($marker === 0xE1 && $segment >= 16 && substr($bytes, $offset + 4, 6) === "Exif\0\0") {
                return $this->fromTiff(substr($bytes, $offset + 10, $segment - 8));
            }
            $offset += 2 + $segment;
        }

        return 1;
    }

    public function apply(GdImage $image, int $orientation): GdImage|false
    {
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }
        $angle = match ($orientation) {
            3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private function fromTiff(string $data): int
    {
        $order = substr($data, 0, 2);
        if (strlen($data) < 8 || ! in_array($order, ['II', 'MM'], true)) {
            return 1;
        }
        $short = $order === 'II' ? 'v' : 'n';
        $long = $order === 'II' ? 'V' : 'N';
        $unpackShort = static fn (int $index): int => unpack($short, $data, $index)[1];
        if ($unpackShort(2) !== 42) {
            return 1;
        }
        $directory = unpack($long, $data, 4)[1];
        if ($directory < 8 || $directory > strlen($data) - 2) {
            return 1;
        }
        $start = $directory + 2;
        $count = min($unpackShort($directory), intdiv(strlen($data) - $start, 12));
        for ($index = 0; $index < $count; $index++) {
            $entry = $start + $index * 12;
            if ($unpackShort($entry) === 0x0112 && $unpackShort($entry + 2) === 3
                && unpack($long, $data, $entry + 4)[1] === 1) {
                $orientation = $unpackShort($entry + 8);

                return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
            }
        }

        return 1;
    }
}
