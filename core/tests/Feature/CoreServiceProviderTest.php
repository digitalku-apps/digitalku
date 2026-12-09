<?php

use Illuminate\Support\Facades\Artisan;

it('merges the dk config', function () {
    expect(config('dk.table_prefix'))->toBe('dk_');
});

it('loads dk translations', function () {
    app()->setLocale('en');
    expect(__('dk::general.powered_by', ['name' => 'Digitalku']))->toBe('Powered by Digitalku');
});

it('runs the dk:about command', function () {
    $this->artisan('dk:about')->assertSuccessful();
});

it('prints dk:about --json for hosting panels', function () {
    expect(Artisan::call('dk:about', ['--json' => true]))->toBe(0);
    $report = json_decode(Artisan::output(), true);

    expect($report)->toMatchArray(['core' => Digitalku\Core\Digitalku::version(), 'installed' => false, 'demo' => false])
        ->and($report)->toHaveKeys(['app', 'version', 'php', 'laravel', 'theme', 'modules']);
});
