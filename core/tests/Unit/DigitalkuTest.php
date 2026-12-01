<?php

use Digitalku\Core\Digitalku;

it('reads the core version from module.json', function () {
    expect(Digitalku::version())->toMatch('/^\d+\.\d+\.\d+/');
});
