<?php

declare(strict_types=1);

namespace App\Siakad;

use App\Siakad\Akademik\Livewire as Akademik;
use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\Prodi;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Livewire\Livewire;

/**
 * Siakad Kampus domain (spec 20). Lives in the app, but plugs into core
 * like a module: views/lang under "siakad::", admin routes under
 * /admin/siakad (dk.siakad.admin.*), migrations in app/Siakad/database.
 */
class SiakadServiceProvider extends ModuleServiceProvider
{
    public const ROLES = ['baak', 'kaprodi', 'dosen', 'mahasiswa', 'keuangan'];

    public function name(): string
    {
        return 'siakad';
    }

    protected function moduleRoot(): string
    {
        return __DIR__;
    }

    public function boot(): void
    {
        parent::boot();

        foreach ([
            'fakultas-table' => Akademik\FakultasTable::class, 'fakultas-form' => Akademik\FakultasForm::class,
            'prodi-table' => Akademik\ProdiTable::class, 'prodi-form' => Akademik\ProdiForm::class,
            'semester-table' => Akademik\SemesterTable::class, 'semester-form' => Akademik\SemesterForm::class,
            'ruang-table' => Akademik\RuangTable::class, 'ruang-form' => Akademik\RuangForm::class,
            'matakuliah-table' => Akademik\MataKuliahTable::class, 'matakuliah-form' => Akademik\MataKuliahForm::class,
            'kurikulum-table' => Akademik\KurikulumTable::class, 'kurikulum-form' => Akademik\KurikulumForm::class,
            'kurikulum-isi' => Akademik\KurikulumIsi::class,
        ] as $name => $class) {
            Livewire::component('siakad-'.$name, $class);
        }
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $crud = ['view', 'create', 'update', 'delete', 'export'];
        $l = fn (string $k) => "siakad::siakad.permissions.{$k}";

        $permissions->group('siakad', $l('group'))
            ->resource('fakultas', $crud, $l('fakultas'))
            ->resource('prodi', $crud, $l('prodi'))
            ->resource('semester', $crud, $l('semester'))
            ->resource('ruang', $crud, $l('ruang'))
            ->resource('matakuliah', $crud, $l('matakuliah'))
            ->resource('kurikulum', $crud, $l('kurikulum'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "siakad::siakad.roles.{$role}");
        }

        $permissions->grant(PermissionRegistry::ADMIN, 'siakad.*')
            ->grant('baak', 'siakad.*')
            ->grant('kaprodi', ['siakad.*.view', 'siakad.prodi.update', 'siakad.matakuliah.*', 'siakad.kurikulum.*'], ['siakad.ruang.*'])
            ->grant('keuangan', ['siakad.prodi.view', 'siakad.semester.view']);
    }

    public function scopes(ScopeRegistry $scopes): void
    {
        $scopes->type('fakultas', 'siakad::siakad.scopes.fakultas')
            ->options(fn () => Fakultas::options())
            ->expandsTo('prodi', fn (array $ids) => Prodi::withoutDataScope()->whereIn('fakultas_id', $ids)->pluck('id')->all());
        $scopes->type('prodi', 'siakad::siakad.scopes.prodi')
            ->options(fn () => Prodi::withoutDataScope()->orderBy('kode')->get()->mapWithKeys(fn (Prodi $p) => [$p->id => $p->label()])->all());

        $scopes->forRole('baak', ['fakultas', 'prodi'])
            ->forRole('kaprodi', ['prodi'])
            ->forRole('keuangan', ['fakultas', 'prodi'])
            ->forRole('dosen', [ScopeRegistry::SELF])
            ->forRole('mahasiswa', [ScopeRegistry::SELF]);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('akademik', 'siakad::siakad.menu.group', 100);
        $menu->item('siakad-master')->label('siakad::siakad.menu.master')->icon('database')->group('akademik')->order(90);

        $order = 0;
        foreach (['fakultas' => 'building-2', 'prodi' => 'graduation-cap', 'semester' => 'calendar-range', 'kurikulum' => 'list-tree', 'matakuliah' => 'book-open', 'ruang' => 'door-open'] as $key => $icon) {
            $menu->item('siakad-'.$key)->label("siakad::siakad.menu.{$key}")->icon($icon)
                ->route("dk.siakad.admin.{$key}")->can("siakad.{$key}.view")->parent('siakad-master')->order($order += 10);
        }
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $k) => "siakad::siakad.settings.{$k}";

        $settings->category('kampus', $l('label'))->icon('landmark')->order(15)->permission('siakad.prodi.update')
            ->card('identity', $l('identity.label'), function (Card $c) use ($l) {
                $c->description($l('identity.description'));
                $c->text('kode_pt')->label($l('identity.kode_pt'))->help($l('identity.kode_pt_help'))->rules('nullable|string|max:10');
                $c->text('nama')->label($l('identity.nama'))->rules('nullable|string|max:150');
                $c->text('singkatan')->label($l('identity.singkatan'))->rules('nullable|string|max:30');
                $c->keywords(['kampus', 'perguruan tinggi', 'pddikti', 'kode pt']);
            });
    }
}
