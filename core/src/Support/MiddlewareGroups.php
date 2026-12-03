<?php

declare(strict_types=1);

namespace Digitalku\Core\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel as KernelContract;
use Illuminate\Foundation\Http\Kernel;

/**
 * Adds middleware to a route group so that it stays there. The HTTP kernel
 * keeps its own copy of the groups and copies it over the router whenever a
 * package calls Kernel::appendMiddlewareToGroup() (Laravel Boost, …), which
 * silently dropped middleware pushed straight onto the router. Going through
 * the kernel keeps both in step; the router is used only without a kernel.
 */
final class MiddlewareGroups
{
    public static function append(Application $app, string $group, string $middleware): void
    {
        self::add($app, $group, $middleware, false);
    }

    public static function prepend(Application $app, string $group, string $middleware): void
    {
        self::add($app, $group, $middleware, true);
    }

    private static function add(Application $app, string $group, string $middleware, bool $prepend): void
    {
        $kernel = $app->bound(KernelContract::class) ? $app->make(KernelContract::class) : null;
        if ($kernel instanceof Kernel && array_key_exists($group, $kernel->getMiddlewareGroups())) {
            $prepend ? $kernel->prependMiddlewareToGroup($group, $middleware) : $kernel->appendMiddlewareToGroup($group, $middleware);

            return;
        }

        $router = $app['router'];
        $prepend ? $router->prependMiddlewareToGroup($group, $middleware) : $router->pushMiddlewareToGroup($group, $middleware);
    }
}
