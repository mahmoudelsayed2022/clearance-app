<?php

namespace App\Support;

/**
 * Picks the Arabic copy of a name in the Arabic interface, falling back to
 * the English one when no Arabic name was entered.
 */
class Localized
{
    public static function isArabic(): bool
    {
        return app()->getLocale() === 'ar';
    }

    public static function pick(?string $english, ?string $arabic): ?string
    {
        return self::isArabic() && filled($arabic) ? $arabic : $english;
    }
}
