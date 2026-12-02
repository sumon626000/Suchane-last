<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

class LocalizedValues
{
    private const array BanglaDigits = [
        '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
        '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
    ];

    public static function normalizeDigits(string $input): string
    {
        return strtr($input, array_flip(self::BanglaDigits));
    }

    public static function date(DateTimeInterface $date, SiteLanguage $locale): string
    {
        return CarbonImmutable::instance($date)->setTimezone('Asia/Dhaka')->locale($locale->value)->isoFormat('LL');
    }

    public static function dateTime(DateTimeInterface $date, SiteLanguage $locale): string
    {
        return CarbonImmutable::instance($date)->setTimezone('Asia/Dhaka')->locale($locale->value)->isoFormat('LLL');
    }

    public static function digits(int $value, SiteLanguage $locale): string
    {
        return $locale === SiteLanguage::Bangla ? strtr((string) $value, self::BanglaDigits) : (string) $value;
    }

    public static function taka(int $amountInPaisa, SiteLanguage $locale): string
    {
        $wholeTaka = (string) abs(intdiv($amountInPaisa, 100));
        $paisa = str_pad((string) abs($amountInPaisa % 100), 2, '0', STR_PAD_LEFT);
        $amount = ($amountInPaisa < 0 ? '-' : '').preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $wholeTaka).'.'.$paisa;

        return $locale === SiteLanguage::Bangla
            ? '৳'.strtr($amount, self::BanglaDigits)
            : 'BDT '.$amount;
    }
}
