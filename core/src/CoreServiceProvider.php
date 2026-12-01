<?php

declare(strict_types=1);

namespace Digitalku\Core;

use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dk.php', 'dk');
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
            ]);
        }
    }
}
