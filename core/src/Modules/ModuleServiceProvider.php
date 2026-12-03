<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Core\Dashboard\WidgetRegistry;
use Digitalku\Core\Health\HealthRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Notifications\NotificationRegistry;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\UI\Commands\CommandRegistry;
use Digitalku\Core\Users\Profile\ProfileRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base provider for Digitalku modules.
 *
 * Loads resources from the standard module layout automatically:
 *   config/{name}.php            → config('dk-{name}')
 *   database/migrations/
 *   resources/views/             → view('{name}::...')
 *   lang/                        → __('{name}::...')
 *   routes/web.php, admin.php, api.php (api: /api/v1/{name}, only with an API module)
 *
 * Override the registry hooks to contribute to core:
 *   permissions(PermissionRegistry)  roles, permissions, default grants
 *   menus(MenuRegistry)              admin sidebar items
 *   settings(SettingsRegistry)       settings categories, cards and fields
 *   widgets(WidgetRegistry)          dashboard widgets
 *   scopes(ScopeRegistry)            data scope types
 *   commandPalette(CommandRegistry)  command palette sources
 *   notifications(NotificationRegistry) notification types and default channels
 *   health(HealthRegistry)           health checks (Tools → Health)
 *   profile(ProfileRegistry)         extra sections on the profile page
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /** Module name as written in module.json. */
    abstract public function name(): string;

    public function register(): void
    {
        $config = $this->modulePath('config/'.$this->name().'.php');

        if (is_file($config)) {
            $this->mergeConfigFrom($config, 'dk-'.$this->name());
        }

        // In register(), not boot(): another provider may translate this module's texts while booting
        // (e.g. settings cards), and a group read before its namespace exists is memoised empty.
        if (is_dir($lang = $this->modulePath('lang'))) {
            $this->loadTranslationsFrom($lang, $this->name());
        }
    }

    public function boot(): void
    {
        $name = $this->name();

        $this->loadMigrationsFrom($this->modulePath('database/migrations'));

        if (is_dir($views = $this->modulePath('resources/views'))) {
            $this->loadViewsFrom($views, $name);
        }

        $this->bootRoutes();

        $this->permissions($this->app->make(PermissionRegistry::class));
        $this->menus($this->app->make(MenuRegistry::class));
        $this->settings($this->app->make(SettingsRegistry::class));
        $this->widgets($this->app->make(WidgetRegistry::class));
        $this->scopes($this->app->make(ScopeRegistry::class));
        $this->commandPalette($this->app->make(CommandRegistry::class));
        $this->notifications($this->app->make(NotificationRegistry::class));
        $this->health($this->app->make(HealthRegistry::class));
        $this->profile($this->app->make(ProfileRegistry::class));
    }

    public function settings(SettingsRegistry $settings): void {}

    public function permissions(PermissionRegistry $permissions): void {}

    public function menus(MenuRegistry $menu): void {}

    public function widgets(WidgetRegistry $widgets): void {}

    public function scopes(ScopeRegistry $scopes): void {}

    public function commandPalette(CommandRegistry $commands): void {}

    public function notifications(NotificationRegistry $notifications): void {}

    public function health(HealthRegistry $health): void {}

    public function profile(ProfileRegistry $profile): void {}

    protected function bootRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $name = $this->name();

        if (is_file($web = $this->modulePath('routes/web.php'))) {
            Route::middleware('web')->name("dk.{$name}.")->group($web);
        }

        if (is_file($admin = $this->modulePath('routes/admin.php'))) {
            // Same stack as core admin pages: signed in, 2FA passed, user locale.
            Route::middleware([...(array) config('dk.admin.middleware', ['web']), 'auth', 'dk.locale', 'dk.2fa'])
                ->prefix(config('dk.admin.prefix', 'admin').'/'.$name)
                ->name("dk.{$name}.admin.")
                ->group($admin);
        }

        // Only when an API module provides authentication (config dk.api.middleware).
        $apiMiddleware = config('dk.api.middleware');
        if (is_file($api = $this->modulePath('routes/api.php')) && is_array($apiMiddleware) && $apiMiddleware !== []) {
            Route::middleware($apiMiddleware)->prefix('api/v1/'.$name)->name("dk.{$name}.api.")->group($api);
        }
    }

    /** Root directory of the module (the folder containing module.json). */
    protected function moduleRoot(): string
    {
        $file = (string) (new ReflectionClass($this))->getFileName();
        $dir = dirname($file);

        while ($dir !== dirname($dir)) {
            if (is_file($dir.'/module.json')) {
                return $dir;
            }
            $dir = dirname($dir);
        }

        return dirname($file, 2);
    }

    protected function modulePath(string $path = ''): string
    {
        return rtrim($this->moduleRoot().'/'.$path, '/');
    }
}
