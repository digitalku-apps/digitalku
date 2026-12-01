<?php

declare(strict_types=1);

namespace Digitalku\Core;

use Digitalku\Core\Modules\ModuleDiscovery;
use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dk.php', 'dk');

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
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'dk');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/dk.php' => config_path('dk.php'),
            ], 'dk-config');

            $this->commands([
                Console\AboutCommand::class,
                Console\Modules\ListCommand::class,
                Console\Modules\EnableCommand::class,
                Console\Modules\DisableCommand::class,
                Console\Modules\SyncCommand::class,
                Console\Modules\CacheCommand::class,
            ]);

            $this->optimizes(
                optimize: 'dk:module:cache',
                clear: 'dk:module:cache --clear',
                key: 'dk-modules',
            );
        }
    }
}
