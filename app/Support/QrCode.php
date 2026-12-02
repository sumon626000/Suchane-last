<?php

namespace App\Support;

use InvalidArgumentException;

class QrCode
{
    public function png(string $text): string
    {
        [$version, $capacity, $blocks, $ecc] = match (true) {
            strlen($text) <= 78 => [4, 80, 1, 20],
            strlen($text) <= 106 => [5, 108, 1, 26],
            strlen($text) <= 134 => [6, 136, 2, 18],
            default => throw new InvalidArgumentException('The QR destination exceeds the supported size.'),
        };
        $bits = '0100'.str_pad(decbin(strlen($text)), 8, '0', STR_PAD_LEFT);
        foreach (str_split($text) as $character) {
            $bits .= str_pad(decbin(ord($character)), 8, '0', STR_PAD_LEFT);
        }
        $bits .= '0000';
        $data = array_map(bindec(...), str_split($bits, 8));
        for ($i = 0; count($data) < $capacity; $i++) {
            $data[] = $i % 2 === 0 ? 0xEC : 0x11;
        }
        $chunks = array_chunk($data, intdiv($capacity, $blocks));
        $checks = array_map(fn (array $chunk): array => $this->correction($chunk, $ecc), $chunks);
        $interleaved = [...$this->interleave($chunks), ...$this->interleave($checks)];
        $bits = implode('', array_map(fn (int $code): string => str_pad(decbin($code), 8, '0', STR_PAD_LEFT), $interleaved));
        $modules = $this->matrix(17 + 4 * $version, $bits);
        $scale = 7;
        $edge = (count($modules) + 8) * $scale;
        $image = imagecreatetruecolor($edge, $edge);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);
        foreach ($modules as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    imagefilledrectangle($image, ($x + 4) * $scale, ($y + 4) * $scale, ($x + 5) * $scale - 1, ($y + 5) * $scale - 1, $black);
                }
            }
        }
        ob_start();
        try {
            imagepng($image);

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function interleave(array $blocks): array
    {
        $result = [];
        for ($i = 0; $i < count($blocks[0]); $i++) {
            foreach ($blocks as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    private function correction(array $data, int $degree): array
    {
        $divisor = [1];
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            $next = [...$divisor, 0];
            foreach ($divisor as $position => $coefficient) {
                $next[$position + 1] ^= $this->multiply($coefficient, $root);
            }
            $divisor = $next;
            $root = $this->multiply($root, 2);
        }
        $remainder = array_fill(0, $degree, 0);
        foreach ($data as $word) {
            $lead = $word ^ array_shift($remainder);
            $remainder[] = 0;
            foreach ($remainder as $position => $value) {
                $remainder[$position] = $value ^ $this->multiply($divisor[$position + 1], $lead);
            }
        }

        return $remainder;
    }

    private function multiply(int $a, int $b): int
    {
        $result = 0;
        while ($b > 0) {
            if ($b & 1) {
                $result ^= $a;
            }
            $a <<= 1;
            if ($a & 0x100) {
                $a ^= 0x11D;
            }
            $b >>= 1;
        }

        return $result;
    }

    private function matrix(int $size, string $bits): array
    {
        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        for ($i = 0; $i < $size; $i++) {
            $matrix[6][$i] = $matrix[$i][6] = $i % 2 === 0;
        }
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$centerX, $centerY]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $centerX + $dx;
                    $y = $centerY + $dy;
                    if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) {
                        $distance = max(abs($dx), abs($dy));
                        $matrix[$y][$x] = $distance !== 2 && $distance !== 4;
                    }
                }
            }
        }
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $matrix[$size - 7 + $dy][$size - 7 + $dx] = max(abs($dx), abs($dy)) !== 1;
            }
        }

        // The format word selects error-correction level L and mask 0.
        $formatBit = static fn (int $i): bool => ((0x77C4 >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $matrix[$i][8] = $formatBit($i);
        }
        $matrix[7][8] = $formatBit(6);
        $matrix[8][8] = $formatBit(7);
        $matrix[8][7] = $formatBit(8);
        for ($i = 9; $i <= 14; $i++) {
            $matrix[8][14 - $i] = $formatBit($i);
        }
        for ($i = 0; $i <= 7; $i++) {
            $matrix[8][$size - 1 - $i] = $formatBit($i);
        }
        for ($i = 8; $i <= 14; $i++) {
            $matrix[$size - 15 + $i][8] = $formatBit($i);
        }
        $matrix[$size - 8][8] = true;

        $index = 0;
        $upward = true;
        for ($right = $size - 1; $right > 0; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $y = $upward ? $size - 1 - $step : $step;
                foreach ([$right, $right - 1] as $x) {
                    if ($matrix[$y][$x] === null) {
                        $value = ($bits[$index++] ?? '0') === '1';
                        $matrix[$y][$x] = $value !== (($x + $y) % 2 === 0);
                    }
                }
            }
            $upward = ! $upward;
        }

        return $matrix;
    }
}
