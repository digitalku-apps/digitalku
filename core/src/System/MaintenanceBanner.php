<?php

declare(strict_types=1);

namespace Digitalku\Core\System;

use Digitalku\Core\UI\Banner;
use Digitalku\Core\UI\BannerRegistry;

/** Admin banner while maintenance mode is on. */
final class MaintenanceBanner
{
    public static function register(BannerRegistry $banners): void
    {
        $banners->add('maintenance', function (): ?Banner {
            if (! Maintenance::enabled()) {
                return null;
            }
            $user = auth()->user();

            return new Banner(
                message: __('dk::system.maintenance.banner'),
                type: 'warning',
                actionLabel: $user?->can('core.settings.system') ? __('dk::system.maintenance.manage') : null,
                actionUrl: $user?->can('core.settings.system') ? route('dk.admin.settings', ['category' => 'system']).'#card-maintenance' : null,
            );
        }, priority: 20);
    }
}
