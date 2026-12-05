<?php

declare(strict_types=1);

namespace App\Shop;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;

/**
 * E-commerce domain (spec 30). Lives in the app, but plugs into core like a
 * module: views/lang under "shop::", admin routes under /admin/shop
 * (dk.shop.admin.*), migrations in app/Shop/database.
 */
class ShopServiceProvider extends ModuleServiceProvider
{
    public const ROLES = ['manajer-toko', 'staf-gudang', 'kasir', 'cs'];

    public function name(): string
    {
        return 'shop';
    }

    protected function moduleRoot(): string
    {
        return __DIR__;
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $l = fn (string $k) => "shop::shop.permissions.{$k}";

        $permissions->group('shop', $l('group'))
            ->resource('settings', ['update'], $l('settings'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "shop::shop.roles.{$role}");
        }

        $permissions->grant(PermissionRegistry::ADMIN, 'shop.*')
            ->grant('manajer-toko', ['shop.*']);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('toko', 'shop::shop.menu.group_toko', 90)
            ->group('katalog', 'shop::shop.menu.group_katalog', 100)
            ->group('toko-laporan', 'shop::shop.menu.group_laporan', 120);
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $k) => "shop::shop.settings.{$k}";

        $settings->category('toko', $l('label'))->icon('store')->order(15)->permission('shop.settings.update')
            ->card('kontak', $l('kontak.label'), function (Card $c) use ($l) {
                $c->description($l('kontak.description'));
                $c->text('whatsapp')->label($l('kontak.whatsapp'))->help($l('kontak.whatsapp_help'))->rules(['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/']);
                $c->textarea('jam')->label($l('kontak.jam'))->help($l('kontak.jam_help'))->translatable()->rules('nullable');
                $c->keywords(['toko', 'store', 'kontak', 'contact', 'whatsapp', 'jam buka']);
            })
            ->card('pesanan', $l('pesanan.label'), function (Card $c) use ($l) {
                $c->description($l('pesanan.description'));
                $c->number('batas_bayar_jam')->label($l('pesanan.batas_bayar_jam'))->help($l('pesanan.batas_bayar_jam_help'))
                    ->default(24)->rules('required|integer|min:1|max:720');
                $c->toggle('checkout_tamu')->label($l('pesanan.checkout_tamu'))->help($l('pesanan.checkout_tamu_help'))->default(true);
                $c->toggle('registrasi')->label($l('pesanan.registrasi'))->help($l('pesanan.registrasi_help'))->default(true);
                $c->text('format_nomor')->label($l('pesanan.format_nomor'))->help($l('pesanan.format_nomor_help'))
                    ->default('INV/{Ymd}/{urut}')->rules(['required', 'string', 'max:40', 'regex:/\{urut\}/']);
                $c->keywords(['pesanan', 'order', 'checkout', 'tamu', 'guest', 'invoice']);
            });
    }
}
