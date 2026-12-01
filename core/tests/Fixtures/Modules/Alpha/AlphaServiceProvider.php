<?php

namespace Digitalku\Core\Tests\Fixtures\Modules\Alpha;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Users\Profile\ProfileRegistry;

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

    public function profile(ProfileRegistry $profile): void
    {
        $profile->section('alpha-keys', 'alpha::profile', order: 10);
        $profile->section('alpha-hidden', 'alpha::profile', visible: fn () => false);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('alpha', ['id' => 'Alfa', 'en' => 'Alpha'], 50);
        $menu->item('alpha.items')->label(['id' => 'Item', 'en' => 'Items'])
            ->route('dk.alpha.admin.ping')->can('alpha.items.view')->group('alpha');
    }

    public function settings(SettingsRegistry $settings): void
    {
        $settings->category('alpha', ['id' => 'Alfa', 'en' => 'Alpha'])->order(55)->permission('alpha.items.view')
            ->card('api', ['id' => 'Kunci API', 'en' => 'API keys'], function (Card $c) {
                $c->toggle('enabled')->label(['id' => 'Aktif', 'en' => 'Enabled'])->default(false);
                $c->secret('token')->label(['id' => 'Token', 'en' => 'Token'])->rules('nullable|string|min:4');
                $c->keywords(['gateway']);
            });
    }
}
