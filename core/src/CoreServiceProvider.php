<?php

declare(strict_types=1);

namespace Digitalku\Core;

use Digitalku\Core\Access\CorePermissions;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\SyncPermissionsOnModuleEnabled;
use Digitalku\Core\Branding\BrandStyles;
use Digitalku\Core\Dashboard\CoreWidgets;
use Digitalku\Core\Dashboard\WidgetRegistry;
use Digitalku\Core\Http\Controllers\Auth\PasswordResetController;
use Digitalku\Core\Http\Middleware\EnsureTwoFactorIsSetUp;
use Digitalku\Core\Http\Middleware\RequirePassword;
use Digitalku\Core\Menu\CoreMenu;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\Events\ModuleEnabled;
use Digitalku\Core\Modules\ModuleDiscovery;
use Digitalku\Core\Modules\ModuleManager;
use Digitalku\Core\Settings\CoreSettings;
use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Settings\SettingsStore;
use Digitalku\Core\Settings\SettingsTransfer;
use Digitalku\Core\Support\MiddlewareGroups;
use Digitalku\Core\UI\BannerRegistry;
use Digitalku\Core\UI\Commands\CommandRegistry;
use Digitalku\Core\UI\Commands\CoreCommands;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Models\Activity;
use Spatie\Translatable\Translatable;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dk.php', 'dk');
        // Shared even when spatie's provider is not discovered, so the fallback set in boot() applies everywhere.
        $this->app->singletonIf(Translatable::class);
        // In register(), not boot(): settings cards translate labels (e.g. theme options) as soon as
        // SettingsRegistry is resolved, which may happen before boot; a group read before its
        // namespace exists is memoised empty and would show raw keys like dk::theme.custom_code.css.
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'dk');
        // After every provider registered (spatie merges its config in register()).
        $this->app->booting(function () {
            $this->configurePermissionTables();
            // Core registers the permission check itself, after AbilityLimit (see boot()).
            $this->app['config']->set('permission.register_permission_check_method', false);
            $this->configureAuditLog();
            // Error pages (404, 500, …) with the license credit, after the app's own errors/ views.
            $this->app['config']->push('view.paths', __DIR__.'/../resources/error-views');
            // Branded email layout/button from core, the rest from Laravel.
            $this->app['config']->set('mail.markdown.paths', array_values(array_unique([
                __DIR__.'/../resources/views/mail', ...(array) $this->app['config']->get('mail.markdown.paths', []),
            ])));
        });

        $this->app->singleton(PermissionRegistry::class, fn () => tap(new PermissionRegistry, CorePermissions::register(...)));
        $this->app->singleton(Access\Scopes\ScopeRegistry::class);
        $this->app->singleton(Access\Scopes\DataScopes::class);
        $this->app->singleton(MenuRegistry::class, fn () => tap(new MenuRegistry, CoreMenu::register(...)));
        $this->app->singleton(SettingsRegistry::class, fn () => tap(new SettingsRegistry, CoreSettings::register(...)));
        $this->app->singleton(SettingsStore::class);
        $this->app->singleton(Notifications\NotificationRegistry::class, fn () => tap(new Notifications\NotificationRegistry, Notifications\CoreNotifications::register(...)));
        $this->app->singleton(Notifications\NotificationChannels::class);
        $this->app->singleton(Notifications\MailLog::class);
        // SMTP and sender from Settings → Email, applied before any mailer is built.
        $this->app->resolving('mail.manager', fn () => Notifications\MailSettings::apply($this->app['config']));
        $this->app->singleton(Localization\TranslationOverrides::class);
        $this->app->singleton(Localization\TranslationCatalog::class);
        $this->app->extend('translation.loader', fn ($loader, $app) => new Localization\DatabaseLoader(Localization\LaravelTranslations::apply($loader, $app['files']), $app->make(Localization\TranslationOverrides::class)));
        $this->app->singleton(Preferences::class);
        $this->app->singleton(SettingsTransfer::class);
        $this->app->singleton(BrandStyles::class);
        $this->app->singleton(CommandRegistry::class, fn () => tap(new CommandRegistry, CoreCommands::register(...)));
        $this->app->singleton(WidgetRegistry::class, fn () => tap(new WidgetRegistry, CoreWidgets::register(...)));
        $this->app->singleton(Users\Profile\ProfileRegistry::class);
        $this->app->singleton(UI\MediaPicker::class);
        $this->app->singleton(Theme\HeadRegistry::class);
        $this->app->scoped(Theme\PageMeta::class);
        $this->app->scoped(Access\AbilityLimit::class);
        $this->app->singleton(UI\Table\TableExporter::class);
        $this->app->singleton(BannerRegistry::class, fn () => tap(new BannerRegistry, function (BannerRegistry $banners) {
            System\MaintenanceBanner::register($banners);
            Attribution\AttributionBanner::register($banners);
            Auth\ImpersonationBanner::register($banners);
        }));
        $this->app->singleton(Health\HealthRegistry::class, fn ($app) => tap(new Health\HealthRegistry($app['cache.store']), Health\CoreChecks::register(...)));
        $this->app->singleton(System\Scheduler::class, fn ($app) => new System\Scheduler($app['cache.store']));

        $this->app->singleton(Theme\ThemeDiscovery::class, fn ($app) => new Theme\ThemeDiscovery(
            vendorPath: $app->basePath('vendor'),
            extraPaths: array_values((array) $app['config']->get('dk.themes.paths', [])),
        ));
        $this->app->singleton(Theme\ThemeManager::class);
        $this->app->singleton(Theme\FrontMenu::class);
        // Theme options and custom code cards (need the stored active theme).
        $this->app->afterResolving(SettingsRegistry::class, function (SettingsRegistry $settings) {
            try {
                $this->app->make(Theme\ThemeManager::class)->registerSettings($settings);
            } catch (\Throwable) {
                // not installed yet
            }
            Theme\CustomCode::registerSettings($settings);
        });

        $this->app->singleton(ModuleDiscovery::class, fn ($app) => new ModuleDiscovery(
            vendorPath: $app->basePath('vendor'),
            extraPaths: array_values((array) $app['config']->get('dk.modules.paths', [])),
        ));

        $this->app->singleton(ModuleManager::class, fn ($app) => new ModuleManager(
            app: $app,
            discovery: $app->make(ModuleDiscovery::class),
            files: $app['files'],
            db: $app['db'],
            cachePath: $app->bootstrapPath('cache/dk-modules.php'),
        ));

        $this->app->make(ModuleManager::class)->registerProviders();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'dk');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        // Translatable fields filled in only some languages show any filled language instead of an empty text.
        $this->app->make(Translatable::class)->fallback(fallbackAny: true);
        $this->bootAuth();
        $this->bootAdminRoutes();

        // A limited credential (e.g. API token) never gets more than it was given…
        Gate::before(fn ($user, string $ability) => $this->app->make(Access\AbilityLimit::class)->denies($ability) ? false : null);
        // …otherwise Super Admin bypasses every permission check.
        Gate::before(fn ($user) => $user instanceof Authorizable && method_exists($user, 'hasRole')
            && $user->hasRole(PermissionRegistry::SUPER_ADMIN) ? true : null);
        // Then the user's own permissions (spatie's check, registered here to keep this order).
        Gate::before(function ($user, string $ability, array &$args = []) {
            if (is_string($args[0] ?? null) && ! class_exists($args[0])) {
                $guard = array_shift($args);
            }

            return method_exists($user, 'checkPermissionTo') && $user->checkPermissionTo($ability, $guard ?? null) ? true : null;
        });

        Event::listen(ModuleEnabled::class, SyncPermissionsOnModuleEnabled::class);
        Event::listen(Modules\Events\ModuleUninstalled::class, Access\RemovePermissionsOnModuleUninstalled::class);
        Event::subscribe(Audit\AuditSubscriber::class);
        Event::listen(MessageSent::class, [Notifications\MailLog::class, 'onSent']);
        Event::listen(NotificationFailed::class, [Notifications\MailLog::class, 'onFailed']);
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('dk:audit:prune')->dailyAt('02:15'));
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('dk:notifications:prune')->dailyAt('02:30'));
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('dk:health:check --notify')->dailyAt('06:00'));
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('dk:logs:prune')->dailyAt('02:45'));
        // Scheduler heartbeat (Health + Settings → System show when it last ran and how).
        Event::listen(CommandStarting::class, function ($event) {
            if ($event->command === 'schedule:run') {
                $this->app->make(System\Scheduler::class)->heartbeat();
            }
        });
        // Admins keep using the site during maintenance (Super Admin passes through Gate::before).
        Gate::define('dk.maintenance.bypass', fn ($user) => method_exists($user, 'hasRole') && $user->hasRole(PermissionRegistry::ADMIN));
        // First sign-in of a Super Admin lands on Health (spec 07 §9).
        Event::listen(Login::class, System\FirstLogin::class);

        Livewire::component('dk-users-table', Users\UsersTable::class);
        Livewire::component('dk-user-form', Users\UserForm::class);
        Livewire::component('dk-user-password-form', Users\UserPasswordForm::class);
        Livewire::component('dk-profile-form', Users\ProfileForm::class);
        Livewire::component('dk-audit-table', Audit\AuditTable::class);
        Livewire::component('dk-audit-detail', Audit\AuditDetail::class);
        Livewire::component('dk-translations-editor', Localization\TranslationsEditor::class);
        Livewire::component('dk-notification-bell', Notifications\NotificationBell::class);
        Livewire::component('dk-notifications-table', Notifications\NotificationsTable::class);
        Livewire::component('dk-notification-preferences', Notifications\NotificationPreferences::class);
        Livewire::component('dk-mail-log-table', Notifications\MailLogTable::class);
        Livewire::component('dk-settings-page', Settings\Page\SettingsPage::class);
        Livewire::component('dk-settings-card', Settings\Page\SettingsCard::class);
        Livewire::component('dk-theme-picker', Theme\ThemePicker::class);
        Livewire::component('dk-health-page', Health\HealthPage::class);
        Livewire::component('dk-modules-page', Modules\ModulesPage::class);
        Livewire::component('dk-roles-table', Access\Roles\RolesTable::class);
        Livewire::component('dk-role-form', Access\Roles\RoleForm::class);
        Livewire::component('dk-log-viewer', Logs\LogViewer::class);
        Livewire::component('dk-custom-code-history', Theme\CustomCodeHistory::class);

        if ($this->app->environment('local', 'testing')) {
            Livewire::component('dk-demo-form', UI\Demo\DemoForm::class);
            Livewire::component('dk-demo-table', UI\Demo\DemoTable::class);
        }

        // "theme::" views outside HTTP (queue, mail, CLI); requests re-apply it with the session.
        $this->app->booted(function () {
            try {
                $this->app->make(Theme\ThemeManager::class)->apply();
                System\RemoteStorage::register();
            } catch (\Throwable) {
                // not installed yet
            }
        });

        // CLI uses the default language (spec 06 §2); tests keep their own locale.
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            $this->app->booted(function () {
                try {
                    Localization\Locales::apply(Localization\Locales::default());
                } catch (\Throwable) {
                    // not installed / no app key yet (installer, static analysis): keep config locale
                }
            });
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/dk.php' => config_path('dk.php'),
            ], 'dk-config');

            $this->commands([
                Console\AboutCommand::class,
                Console\Audit\PruneCommand::class,
                Console\Notifications\PruneCommand::class,
                Console\Notifications\TestMailCommand::class,
                Console\Lang\MissingCommand::class,
                Console\Lang\ExportCommand::class,
                Console\Lang\ImportCommand::class,
                Console\SyncPermissionsCommand::class,
                Console\Settings\GetCommand::class,
                Console\Settings\SetCommand::class,
                Console\Settings\ExportCommand::class,
                Console\Settings\ImportCommand::class,
                Console\Settings\ClearCacheCommand::class,
                Console\Health\CheckCommand::class,
                Console\Logs\PruneCommand::class,
                Console\Theme\ListCommand::class,
                Console\Theme\ActivateCommand::class,
                Console\Theme\PublishCommand::class,
                Console\Theme\DisableCustomCodeCommand::class,
                Console\Modules\ListCommand::class,
                Console\Modules\EnableCommand::class,
                Console\Modules\UninstallCommand::class,
                Console\Modules\DisableCommand::class,
                Console\Modules\SyncCommand::class,
                Console\Modules\CacheCommand::class,
                Console\Modules\ClearCacheCommand::class,
                Console\Users\ResetTwoFactorCommand::class,
                Console\Users\SetPasswordCommand::class,
                Console\Users\UnlockCommand::class,
                Console\Users\AssignRoleCommand::class,
            ]);

            $this->optimizes(
                optimize: 'dk:module:cache',
                clear: 'dk:module:clear',
                key: 'dk-modules',
            );
        }
    }

    private function bootAuth(): void
    {
        $router = $this->app['router'];
        $router->aliasMiddleware('dk.2fa', EnsureTwoFactorIsSetUp::class);
        $router->aliasMiddleware('dk.password.confirm', RequirePassword::class);
        $router->aliasMiddleware('dk.locale', Http\Middleware\SetAdminLocale::class);
        $router->aliasMiddleware('dk.locale.url', Http\Middleware\SetLocaleFromUrl::class);
        $router->aliasMiddleware('dk.frontend', Http\Middleware\FrontendGate::class);
        foreach ([
            ['web', Http\Middleware\HandleImpersonation::class],
            ['web', Http\Middleware\CheckAttribution::class],
            ['web', Http\Middleware\ApplyTheme::class],
            ['web', Http\Middleware\CheckMaintenance::class],
            ['api', Http\Middleware\CheckMaintenance::class],
            ['web', Http\Middleware\RunScheduleFallback::class],
        ] as [$group, $middleware]) {
            MiddlewareGroups::append($this->app, $group, $middleware);
        }
        // Livewire requests keep the language of the page they came from.
        Livewire::addPersistentMiddleware([Http\Middleware\SetAdminLocale::class]);

        // Frontend routes: default language without prefix, others under /{locale}.
        Route::macro('dkLocalized', function (\Closure $routes) {
            Route::middleware(['dk.locale.url', 'dk.frontend'])->group($routes);
            Route::prefix('{locale}')->where(['locale' => '[a-z]{2,3}(?:[_-][A-Za-z]{2,4})?'])
                ->middleware(['dk.locale.url', 'dk.frontend'])->name(Localization\Locales::ROUTE_PREFIX)->group($routes);
        });

        Authenticate::redirectUsing(fn () => route('dk.login'));
        RedirectIfAuthenticated::redirectUsing(fn () => route('dk.admin.dashboard'));
        ResetPassword::createUrlUsing(PasswordResetController::url(...));
    }

    private function bootAdminRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::get('_theme/{theme}/{path}', Http\Controllers\Theme\ThemeAssetController::class)
            ->where(['theme' => '[a-z0-9-]+', 'path' => '.+'])->name('dk.theme.asset');

        $middleware = (array) config('dk.admin.middleware', ['web']);
        $prefix = config('dk.admin.prefix', 'admin');

        Route::middleware([...$middleware, 'dk.locale'])->prefix($prefix)->name('dk.')
            ->group(__DIR__.'/../routes/auth.php');

        Route::middleware([...$middleware, 'auth', 'dk.locale', 'dk.2fa'])->prefix($prefix)->name('dk.admin.')
            ->group(__DIR__.'/../routes/admin.php');
    }

    /** spatie/laravel-activitylog → dk_audit_log with masking and request context. */
    private function configureAuditLog(): void
    {
        $config = $this->app['config'];

        if (in_array($config->get('activitylog.activity_model'), [null, Activity::class], true)) {
            $config->set('activitylog.activity_model', Audit\AuditEntry::class);
        }
        if (in_array($config->get('activitylog.actions.log_activity'), [null, LogActivityAction::class], true)) {
            $config->set('activitylog.actions.log_activity', Audit\AuditLogAction::class);
        }
        if ($config->get('activitylog.default_log_name') === 'default') {
            $config->set('activitylog.default_log_name', 'core');
        }
    }

    /**
     * Use dk_-prefixed tables for spatie/laravel-permission unless the app
     * published its own configuration with custom table names.
     */
    private function configurePermissionTables(): void
    {
        $config = $this->app['config'];

        if (! in_array($config->get('permission.table_names.roles'), [null, 'roles'], true)) {
            return;
        }

        $config->set('permission.table_names', [
            'roles' => 'dk_roles',
            'permissions' => 'dk_permissions',
            'model_has_permissions' => 'dk_model_has_permissions',
            'model_has_roles' => 'dk_model_has_roles',
            'role_has_permissions' => 'dk_role_has_permissions',
        ]);
    }
}
