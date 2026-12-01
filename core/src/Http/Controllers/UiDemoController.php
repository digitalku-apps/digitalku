<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

/** Component showcase, only registered when APP_ENV=local. */
class UiDemoController
{
    public function __invoke(Factory $views): View
    {
        return $views->make('dk::admin.dev-ui');
    }
}
