<?php

declare(strict_types=1);

namespace Digitalku\Core\UI;

final class Direction
{
    public static function for(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return in_array($locale, (array) config('dk.rtl_locales', ['ar']), true) ? 'rtl' : 'ltr';
    }
}
