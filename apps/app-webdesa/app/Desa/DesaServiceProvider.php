<?php

declare(strict_types=1);

namespace App\Desa;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;

/**
 * Village website domain (spec 50). Lives in the app, but plugs into core like a
 * module: views/lang under "desa::", admin routes under /admin/desa
 * (dk.desa.admin.*), migrations in app/Desa/database.
 */
class DesaServiceProvider extends ModuleServiceProvider
{
    public const ROLES = ['kepala-desa', 'sekretaris', 'operator', 'pelayanan', 'penulis'];

    public function name(): string
    {
        return 'desa';
    }

    protected function moduleRoot(): string
    {
        return __DIR__;
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $l = fn (string $k) => "desa::desa.permissions.{$k}";

        $permissions->group('desa', $l('group'))
            ->resource('settings', ['update'], $l('settings'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "desa::desa.roles.{$role}");
        }

        $permissions->grant(PermissionRegistry::ADMIN, 'desa.*')
            ->grant('sekretaris', ['desa.*']);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('desa', 'desa::desa.menu.group_desa', 90)
            ->group('desa-situs', 'desa::desa.menu.group_situs', 100)
            ->group('desa-layanan', 'desa::desa.menu.group_layanan', 110)
            ->group('desa-laporan', 'desa::desa.menu.group_laporan', 120);
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $k) => "desa::desa.settings.{$k}";

        $settings->category('desa', $l('label'))->icon('landmark')->order(15)->permission('desa.settings.update')
            ->card('profil', $l('profil.label'), function (Card $c) use ($l) {
                $c->description($l('profil.description'));
                $c->select('jenis')->label($l('profil.jenis'))
                    ->options(['desa' => $l('profil.jenis_desa'), 'kelurahan' => $l('profil.jenis_kelurahan')])->default('desa')->rules('required|in:desa,kelurahan');
                $c->text('kecamatan')->label($l('profil.kecamatan'))->rules('nullable|string|max:100');
                $c->text('kabupaten')->label($l('profil.kabupaten'))->help($l('profil.kabupaten_help'))->rules('nullable|string|max:100');
                $c->text('provinsi')->label($l('profil.provinsi'))->rules('nullable|string|max:100');
                $c->text('kode_desa')->label($l('profil.kode_desa'))->help($l('profil.kode_desa_help'))->rules(['nullable', 'regex:/^[0-9.]{10,13}$/']);
                $c->text('kode_pos')->label($l('profil.kode_pos'))->rules(['nullable', 'regex:/^[0-9]{5}$/']);
                $c->text('jam_layanan')->label($l('profil.jam_layanan'))->help($l('profil.jam_layanan_help'))->translatable()->rules('nullable|string|max:150');
                $c->keywords(['desa', 'village', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'kode desa', 'kode pos']);
            })
            ->card('kabar', $l('kabar.label'), function (Card $c) use ($l) {
                $c->description($l('kabar.description'));
                $c->toggle('terbit_sendiri')->label($l('kabar.terbit_sendiri'))->help($l('kabar.terbit_sendiri_help'))->default(false);
                $c->number('per_halaman')->label($l('kabar.per_halaman'))->default(9)->rules('required|integer|min:3|max:60');
                $c->keywords(['kabar', 'berita', 'news', 'artikel', 'article', 'penulis']);
            });
    }
}
