<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class DashboardController
{
    public function __invoke(Factory $views): View
    {
        return $views->make('dk::admin.dashboard');
    }
}
