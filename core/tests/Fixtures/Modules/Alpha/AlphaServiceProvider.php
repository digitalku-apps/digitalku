<?php

namespace Digitalku\Core\Tests\Fixtures\Modules\Alpha;

use Digitalku\Core\Modules\ModuleServiceProvider;

class AlphaServiceProvider extends ModuleServiceProvider
{
    public function name(): string
    {
        return 'alpha';
    }
}
