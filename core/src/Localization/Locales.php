<?php

declare(strict_types=1);

namespace Digitalku\Core\Localization;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;

/**
 * Known languages and which are active (Settings → Language).
 * More languages: add lang/{code}/ files and an entry in config dk.locales.
 */
final class Locales
{
    /** @var array<string, array{name: string, native: string, dir: string, font?: string}> */
    private const array BUILT_IN = [
        'id' => ['name' => 'Indonesian', 'native' => 'Bahasa Indonesia', 'dir' => 'ltr'],
        'en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl', 'font' => 'IBM Plex Sans Arabic'],
    ];

    /** Route name prefix of the URL-prefixed copy of frontend routes. */
    public const string ROUTE_PREFIX = 'localized.';

    /** @return array<string, array{name: string, native: string, dir: string, font?: string}> */
    public static function all(): array
    {
        $extra = (array) config('dk.locales', []);
        $all = self::BUILT_IN;

        foreach ($extra as $code => $meta) {
            if (is_string($code) && is_array($meta)) {
                $all[$code] = [
                    'name' => (string) ($meta['name'] ?? $code),
                    'native' => (string) ($meta['native'] ?? $meta['name'] ?? $code),
                    'dir' => ($meta['dir'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr',
                ] + (isset($meta['font']) ? ['font' => (string) $meta['font']] : []);
            }
        }

        return $all;
    }

    /** @return array<string, string> code → native name */
    public static function options(): array
    {
        return array_map(fn (array $m) => $m['native'], self::all());
    }

    public static function default(): string
    {
        $default = (string) setting('language.default.locale', config('app.locale', 'id'));

        return self::isKnown($default) ? $default : (string) config('app.locale', 'id');
    }

    /** @return list<string> active codes, default first */
    public static function active(): array
    {
        $default = self::default();
        $active = array_values(array_filter(
            array_map('strval', (array) setting('language.default.active', [$default])),
            self::isKnown(...),
        ));

        return array_values(array_unique([$default, ...$active]));
    }

    public static function isActive(string $code): bool
    {
        return in_array($code, self::active(), true);
    }

    public static function isKnown(string $code): bool
    {
        return array_key_exists($code, self::all());
    }

    public static function isRtl(?string $code = null): bool
    {
        $code ??= app()->getLocale();

        return (self::all()[$code]['dir'] ?? null) === 'rtl'
            || in_array($code, (array) config('dk.rtl_locales', []), true);
    }

    public static function font(?string $code = null): ?string
    {
        return self::all()[$code ?? app()->getLocale()]['font'] ?? null;
    }

    public static function native(string $code): string
    {
        return self::all()[$code]['native'] ?? $code;
    }

    /** Pick a usable locale: the candidate if active, else the default. */
    public static function resolve(mixed $candidate): string
    {
        return is_string($candidate) && self::isActive($candidate) ? $candidate : self::default();
    }

    public static function apply(string $locale): void
    {
        app()->setLocale($locale);
        Carbon::setLocale($locale);
    }

    /**
     * URL of the current frontend page in another language
     * (routes registered with Route::dkLocalized()).
     */
    public static function url(string $locale, ?Request $request = null): string
    {
        $request ??= request();
        $route = $request->route();

        if (! $route instanceof Route || $route->getName() === null) {
            return $locale === self::default() ? url('/') : url('/'.$locale);
        }

        $name = (string) $route->getName();
        $base = str_starts_with($name, self::ROUTE_PREFIX) ? substr($name, strlen(self::ROUTE_PREFIX)) : $name;
        // only URI parameters (Route::view() adds "view"/"status" defaults)
        $params = array_diff_key(array_intersect_key($route->parameters(), array_flip($route->parameterNames())), ['locale' => true]);

        if (! app('router')->has(self::ROUTE_PREFIX.$base)) {
            return $request->fullUrl();
        }

        return $locale === self::default()
            ? route($base, $params)
            : route(self::ROUTE_PREFIX.$base, ['locale' => $locale, ...$params]);
    }
}
