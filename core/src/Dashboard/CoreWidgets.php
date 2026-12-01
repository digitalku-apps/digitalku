<?php

declare(strict_types=1);

namespace Digitalku\Core\Dashboard;

final class CoreWidgets
{
    public static function register(WidgetRegistry $widgets): void
    {
        $widgets->widget('core.welcome')->view('dk::widgets.welcome')->width(4)->order(0);
    }
}
