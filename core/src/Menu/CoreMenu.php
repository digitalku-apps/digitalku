<?php

declare(strict_types=1);

namespace Digitalku\Core\Menu;

final class CoreMenu
{
    public static function register(MenuRegistry $menu): void
    {
        $menu->group('main', 'dk::menu.groups.main', 0)
            ->group('system', 'dk::menu.groups.system', 1000);

        $menu->item('dashboard')->label('dk::menu.dashboard')->icon('layout-dashboard')
            ->route('dk.admin.dashboard')->group('main')->order(0);

        $menu->item('users')->label('dk::menu.users')->icon('users')
            ->route('dk.admin.users.index')->can('core.users.view')->group('system')->order(10);
        $menu->item('roles')->label('dk::menu.roles')->icon('shield')
            ->route('dk.admin.roles.index')->can('core.roles.view')->group('system')->order(20);
        $menu->item('settings')->label('dk::menu.settings')->icon('settings')
            ->route('dk.admin.settings')->group('system')->order(30)
            ->can(['core.settings.general', 'core.settings.branding', 'core.settings.appearance', 'core.settings.security',
                'core.settings.email', 'core.settings.language', 'core.settings.notifications', 'core.settings.storage', 'core.settings.system']);
        $menu->item('modules')->label('dk::menu.modules')->icon('puzzle')
            ->route('dk.admin.modules.index')->can('core.modules.view')->group('system')->order(40);

        $menu->item('tools')->label('dk::menu.tools')->icon('wrench')->group('system')->order(90);
        $menu->item('audit')->label('dk::menu.audit')->route('dk.admin.audit.index')->can('core.audit.view')->parent('tools')->order(10);
        $menu->item('translations')->label('dk::menu.translations')->route('dk.admin.translations.index')->can('core.translations.view')->parent('tools')->order(20);
        $menu->item('mail-log')->label('dk::menu.mail_log')->route('dk.admin.mail-log.index')->can('core.settings.email')->parent('tools')->order(25);
        $menu->item('health')->label('dk::menu.health')->route('dk.admin.health')->can('core.health.view')->parent('tools')->order(30);
        $menu->item('logs')->label('dk::menu.logs')->route('dk.admin.logs.index')->can('core.logs.view')->parent('tools')->order(40);
        $menu->item('about')->label('dk::menu.about')->route('dk.admin.about')->can('core.health.view')->parent('tools')->order(90);
    }
}
