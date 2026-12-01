<?php

declare(strict_types=1);

namespace Digitalku\Core\Access;

/**
 * Roles and permissions owned by core.
 */
final class CorePermissions
{
    public static function register(PermissionRegistry $registry): void
    {
        $registry
            ->role(PermissionRegistry::SUPER_ADMIN, 'dk::access.roles.super-admin')
            ->role(PermissionRegistry::ADMIN, 'dk::access.roles.admin')
            ->role(PermissionRegistry::USER, 'dk::access.roles.user');

        $registry->group('core', 'dk::access.groups.core')
            ->resource('users', ['view', 'create', 'update', 'delete', 'impersonate', 'export'], 'dk::access.resources.users')
            ->resource('roles', ['view', 'create', 'update', 'delete'], 'dk::access.resources.roles')
            ->resource('settings', ['general', 'branding', 'appearance', 'security', 'email', 'language', 'notifications', 'storage', 'system', 'custom_code'], 'dk::access.resources.settings')
            ->resource('modules', ['view', 'manage'], 'dk::access.resources.modules')
            ->resource('translations', ['view', 'update'], 'dk::access.resources.translations')
            ->resource('audit', ['view', 'export'], 'dk::access.resources.audit')
            ->resource('health', ['view'], 'dk::access.resources.health')
            ->resource('logs', ['view', 'delete'], 'dk::access.resources.logs');

        // Admin: everything in core except module management, system/storage settings, custom code and log deletion.
        $registry->grant(PermissionRegistry::ADMIN, 'core.*', except: [
            'core.modules.manage',
            'core.settings.system',
            'core.settings.storage',
            'core.settings.custom_code',
            'core.logs.*',
        ]);
    }
}
