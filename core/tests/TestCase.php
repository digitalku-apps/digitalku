<?php

declare(strict_types=1);

namespace Digitalku\Core\Tests;

use BladeUI\Icons\BladeIconsServiceProvider;
use Digitalku\Core\CoreServiceProvider;
use Livewire\LivewireServiceProvider;
use MallardDuck\LucideIcons\BladeLucideIconsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        $this->clearModuleCache();

        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        $this->clearModuleCache();

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            PermissionServiceProvider::class,
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeLucideIconsServiceProvider::class,
            CoreServiceProvider::class,
        ];
    }

    /**
     * Module providers are registered while CoreServiceProvider registers,
     * so the module paths must be configured before providers load.
     */
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('dk.modules.paths', [__DIR__.'/Fixtures/Modules/*']);
        $app['config']->set('dk.themes.paths', [__DIR__.'/Fixtures/Themes']);
        $app['config']->set('dk.themes.fallback', __DIR__.'/Fixtures/Themes/_fallback');
        $app['config']->set('dk.app', 'app-test');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('auth.providers.users.model', Fixtures\User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/database/migrations');
    }

    protected function clearModuleCache(): void
    {
        if (is_file($path = $this->moduleCachePath())) {
            unlink($path);
        }
    }

    protected function moduleCachePath(): string
    {
        return \Orchestra\Testbench\default_skeleton_path().'/bootstrap/cache/dk-modules.php';
    }
}
