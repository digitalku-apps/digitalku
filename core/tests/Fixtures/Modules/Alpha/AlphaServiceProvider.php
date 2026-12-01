<?php

namespace Digitalku\Core\Tests\Fixtures\Modules\Alpha;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;

class AlphaServiceProvider extends ModuleServiceProvider
{
    public function name(): string
    {
        return 'alpha';
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $permissions->role('alpha-operator', ['id' => 'Operator Alfa', 'en' => 'Alpha operator']);
        $permissions->group('alpha', ['id' => 'Alfa', 'en' => 'Alpha'])
            ->resource('items', ['view', 'create']);
        $permissions->grant('alpha-operator', 'alpha.items.*');
        $permissions->grant('admin', 'alpha.*');
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('alpha', ['id' => 'Alfa', 'en' => 'Alpha'], 50);
        $menu->item('alpha.items')->label(['id' => 'Item', 'en' => 'Items'])
            ->route('dk.alpha.admin.ping')->can('alpha.items.view')->group('alpha');
    }
}
