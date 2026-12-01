<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

final class CoreNotifications
{
    public static function register(NotificationRegistry $registry): void
    {
        $registry->type('core.security.new_device', 'dk::notifications.types.new_device')
            ->description('dk::notifications.types.new_device_help')->group('security')->mandatory();
        $registry->type('core.security.two_factor_reset', 'dk::notifications.types.two_factor_reset')
            ->description('dk::notifications.types.two_factor_reset_help')->group('security')->mandatory();
        $registry->type('core.security.password_set', 'dk::notifications.types.password_set')
            ->description('dk::notifications.types.password_set_help')->group('security')->mandatory();
        $registry->type('core.system.health_failed', 'dk::notifications.types.health_failed')
            ->description('dk::notifications.types.health_failed_help')->group('system');
        $registry->type('core.system.attribution', 'dk::notifications.types.attribution')
            ->description('dk::notifications.types.attribution_help')->group('system')->mandatory();
    }
}
