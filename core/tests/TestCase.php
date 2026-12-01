<?php

declare(strict_types=1);

namespace Digitalku\Core\Tests;

use Digitalku\Core\CoreServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [CoreServiceProvider::class];
    }
}
