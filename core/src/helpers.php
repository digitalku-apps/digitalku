<?php

declare(strict_types=1);

use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Settings\SettingsStore;
use Digitalku\Core\Theme\FrontMenu;
use Digitalku\Core\Theme\PageMeta;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Contracts\Auth\Authenticatable;

if (! function_exists('settings')) {
    function settings(): SettingsStore
    {
        return app(SettingsStore::class);
    }
}

if (! function_exists('setting')) {
    /** Global setting value ({category}.{card}.{field}). */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsStore::class)->get($key, $default);
    }
}

if (! function_exists('preference')) {
    /** Setting value for a user (their override, else the global value). */
    function preference(string $key, ?Authenticatable $user = null, mixed $default = null): mixed
    {
        return app(Preferences::class)->get($key, $user, $default);
    }
}

if (! function_exists('theme_option')) {
    /** Option of the current frontend theme (theme.json "options"). */
    function theme_option(string $key, mixed $default = null): mixed
    {
        return app(ThemeManager::class)->option($key, $default);
    }
}

if (! function_exists('asset_theme')) {
    /** URL of a file in the current theme's assets/ folder. */
    function asset_theme(string $path): string
    {
        return app(ThemeManager::class)->asset($path);
    }
}

if (! function_exists('theme_layout')) {
    /** Layout view for a page: @extends(theme_layout($page->layout, 'page')). */
    function theme_layout(?string $layout = null, ?string $type = null): string
    {
        return app(ThemeManager::class)->layout($layout, $type);
    }
}

if (! function_exists('menu')) {
    /**
     * Items of a frontend menu location.
     *
     * @return list<array{label: string, url: string, active: bool, target: string|null, children: list<array<string, mixed>>}>
     */
    function menu(string $location): array
    {
        return app(FrontMenu::class)->get($location);
    }
}

if (! function_exists('page_meta')) {
    /** Meta of the current frontend page: page_meta()->title('...')->description('...'). */
    function page_meta(): PageMeta
    {
        return app(PageMeta::class);
    }
}
