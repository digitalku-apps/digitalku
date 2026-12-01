<?php

it('loads digitalku core', function () {
    expect(config('dk.table_prefix'))->toBe('dk_');
    $this->artisan('dk:about')->assertSuccessful();
});
