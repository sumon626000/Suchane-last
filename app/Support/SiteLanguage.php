<?php

namespace App\Support;

use Illuminate\Http\Request;

enum SiteLanguage: string
{
    case Bangla = 'bn';
    case English = 'en';

    public const string CookieName = 'suchana_language';

    public const string SessionKey = 'preferred_language';

    public static function fromPreference(mixed $value): ?self
    {
        return is_string($value) ? self::tryFrom($value) : null;
    }

    public static function forApi(Request $request): self
    {
        return ($request->headers->has('Accept-Language')
            ? self::fromPreference($request->getPreferredLanguage([self::Bangla->value, self::English->value])) : null)
            ?? self::fromPreference($request->cookie(self::CookieName))
            ?? self::Bangla;
    }

    public function other(): self
    {
        return $this === self::Bangla ? self::English : self::Bangla;
    }

    public function label(): string
    {
        return match ($this) {
            self::Bangla => 'বাংলা',
            self::English => 'English',
        };
    }
}
