<?php

declare(strict_types=1);

namespace Digitalku\Core\Tests;

use Digitalku\Core\CoreServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        $this->clearModuleCache();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        $this->clearModuleCache();

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [CoreServiceProvider::class];
    }

    /**
     * Module providers are registered while CoreServiceProvider registers,
     * so the module paths must be configured before providers load.
     */
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('dk.modules.paths', [__DIR__.'/Fixtures/Modules/*']);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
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
