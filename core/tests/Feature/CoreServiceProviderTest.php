<?php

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
