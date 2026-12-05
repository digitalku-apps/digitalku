<?php

declare(strict_types=1);

namespace App\Shop\Support;

use Digitalku\Core\Localization\Locales;

/** Frontend URLs in the current language (no prefix for the default language). */
final class Url
{
    /** @param  array<string, mixed>  $params */
    public static function to(string $name, array $params = []): string
    {
        return route(self::name($name), self::params($name, $params));
    }

    /** Route name of the current language's variant (falls back to the plain route). */
    public static function name(string $name): string
    {
        return app()->getLocale() !== Locales::default() && app('router')->has(Locales::ROUTE_PREFIX.$name)
            ? Locales::ROUTE_PREFIX.$name
            : $name;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public static function params(string $name, array $params = []): array
    {
        return self::name($name) !== $name ? ['locale' => app()->getLocale(), ...$params] : $params;
    }
}
