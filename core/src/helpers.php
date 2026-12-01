<?php

declare(strict_types=1);

use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Settings\SettingsStore;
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
