<?php

declare(strict_types=1);

namespace App\News\Support;

use Digitalku\Core\Localization\Locales;

/** Frontend URLs in the current (or a given) language; no prefix for the default language. */
final class Url
{
    /** @param  array<string, mixed>  $params */
    public static function to(string $name, array $params = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route(self::name($name, $locale), self::params($name, $params, $locale));
    }

    /** Route name of the language's variant (falls back to the plain route). */
    public static function name(string $name, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale !== Locales::default() && app('router')->has(Locales::ROUTE_PREFIX.$name)
            ? Locales::ROUTE_PREFIX.$name
            : $name;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public static function params(string $name, array $params = [], ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return self::name($name, $locale) !== $name ? ['locale' => $locale, ...$params] : $params;
    }
}
