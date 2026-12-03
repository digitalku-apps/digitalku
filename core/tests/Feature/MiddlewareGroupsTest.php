<?php

use Digitalku\Core\Http\Middleware\ApplyTheme;
use Digitalku\Core\Http\Middleware\CheckAttribution;
use Digitalku\Core\Http\Middleware\CheckMaintenance;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Middleware\ThrottleRequests;

it('keeps core middleware in the web and api groups when a package re-syncs the HTTP kernel', function () {
    // Packages such as Laravel Boost add middleware through the kernel, which copies its groups over the router's.
    app(Kernel::class)->appendMiddlewareToGroup('web', ThrottleRequests::class);

    $groups = app('router')->getMiddlewareGroups();
    expect($groups['web'])->toContain(CheckAttribution::class, ApplyTheme::class, CheckMaintenance::class, ThrottleRequests::class)
        ->and($groups['api'])->toContain(CheckMaintenance::class);
});
