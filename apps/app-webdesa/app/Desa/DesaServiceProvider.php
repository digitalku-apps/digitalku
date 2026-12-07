<?php

declare(strict_types=1);

namespace App\Desa;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Dashboard\WidgetRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Notifications\NotificationRegistry;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Modules\ImportExport\Import\ImporterRegistry;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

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

    public function boot(): void
    {
        parent::boot();

        // Every public page gets the shared $desa data (identity, menu, contacts); themes never query.
        View::composer(['theme::*', 'frontend.*'], fn ($view) => $view->with('desa', $this->app->make(Situs\Situs::class)->desa()));

        foreach ([
            'profil-form' => Profil\Livewire\ProfilForm::class,
            'wilayah-table' => Profil\Livewire\WilayahTable::class, 'wilayah-form' => Profil\Livewire\WilayahForm::class,
            'perangkat-table' => Pemerintahan\Livewire\PerangkatTable::class, 'perangkat-form' => Pemerintahan\Livewire\PerangkatForm::class,
            'lembaga-table' => Pemerintahan\Livewire\LembagaTable::class, 'lembaga-form' => Pemerintahan\Livewire\LembagaForm::class,
            'pengurus-table' => Pemerintahan\Livewire\PengurusTable::class, 'pengurus-form' => Pemerintahan\Livewire\PengurusForm::class,
            'kabar-table' => Kabar\Livewire\KabarTable::class, 'kabar-form' => Kabar\Livewire\KabarForm::class,
            'kategori-table' => Kabar\Livewire\KategoriTable::class, 'kategori-form' => Kabar\Livewire\KategoriForm::class,
            'pengumuman-table' => Kabar\Livewire\PengumumanTable::class, 'pengumuman-form' => Kabar\Livewire\PengumumanForm::class,
            'agenda-table' => Kabar\Livewire\AgendaTable::class, 'agenda-form' => Kabar\Livewire\AgendaForm::class,
            'potensi-table' => Potensi\Livewire\PotensiTable::class, 'potensi-form' => Potensi\Livewire\PotensiForm::class,
            'potensi-kategori-table' => Potensi\Livewire\KategoriPotensiTable::class, 'potensi-kategori-form' => Potensi\Livewire\KategoriPotensiForm::class,
            'umkm-table' => Potensi\Livewire\UmkmTable::class, 'umkm-form' => Potensi\Livewire\UmkmForm::class,
            'produk-table' => Potensi\Livewire\ProdukTable::class, 'produk-form' => Potensi\Livewire\ProdukForm::class,
            'album-table' => Galeri\Livewire\AlbumTable::class, 'album-form' => Galeri\Livewire\AlbumForm::class,
            'video-table' => Galeri\Livewire\VideoTable::class, 'video-form' => Galeri\Livewire\VideoForm::class,
            'apbdes-table' => Transparansi\Livewire\ApbdesTable::class, 'apbdes-form' => Transparansi\Livewire\ApbdesForm::class,
            'apbdes-baris-table' => Transparansi\Livewire\BarisTable::class, 'apbdes-baris-form' => Transparansi\Livewire\BarisForm::class,
            'dokumen-table' => Transparansi\Livewire\DokumenTable::class, 'dokumen-form' => Transparansi\Livewire\DokumenForm::class,
            'penduduk-table' => Penduduk\Livewire\PendudukTable::class, 'penduduk-form' => Penduduk\Livewire\PendudukForm::class,
            'penduduk-nik' => Penduduk\Livewire\NikPenduduk::class,
            'surat-jenis-table' => Surat\Livewire\JenisSuratTable::class, 'surat-jenis-form' => Surat\Livewire\JenisSuratForm::class,
            'surat-table' => Surat\Livewire\SuratTable::class, 'surat-proses' => Surat\Livewire\SuratProses::class, 'surat-baru' => Surat\Livewire\SuratBaru::class,
            'pengaduan-table' => Pengaduan\Livewire\PengaduanTable::class, 'pengaduan-proses' => Pengaduan\Livewire\PengaduanProses::class,
            'laporan' => Laporan\Livewire\LaporanDesa::class,
            'halaman-table' => Halaman\Livewire\HalamanTable::class, 'halaman-form' => Halaman\Livewire\HalamanForm::class,
        ] as $name => $class) {
            Livewire::component('desa-'.$name, $class);
        }

        // Public service forms: 10 tries per 10 minutes per visitor and per form (letter verify/send/download, complaint).
        RateLimiter::for('desa-layanan', fn (Request $request) => Limit::perMinutes(10, 10)->by(($request->ip() ?? '').'|'.($request->route()?->getName() ?? '')));

        // APBDes lines can be imported from Excel through the import wizard (module-import-export).
        $this->callAfterResolving(ImporterRegistry::class, fn (ImporterRegistry $r) => $r->add(Transparansi\ApbdesImporter::class)->add(Penduduk\PendudukImporter::class));

        // Installer (module-installer): village identity, village head and theme, demo village (spec 50 §15).
        $this->callAfterResolving(InstallerRegistry::class, fn (InstallerRegistry $installer) => $installer
            ->add(new Install\DesaStep, after: 'identity')
            ->demo(Install\DemoSeeder::class));

        // SEO (module-seo): sitemap sources, rebuilt when public content changes; a village is a government organisation.
        $this->callAfterResolving(SitemapRegistry::class, fn (SitemapRegistry $sitemap) => Situs\Seo::register($sitemap));
        foreach ([Kabar\Models\Kabar::class, Kabar\Models\Kategori::class, Halaman\Models\Halaman::class, Potensi\Models\Potensi::class,
            Potensi\Models\Umkm::class, Galeri\Models\Album::class, Pemerintahan\Models\Lembaga::class] as $model) {
            $model::saved(fn () => Situs\Seo::segarkan());
            $model::deleted(fn () => Situs\Seo::segarkan());
        }
        $this->app->booted(fn () => $this->app->make(SettingsRegistry::class)->field('seo.organization.type')?->default('GovernmentOrganization'));
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $l = fn (string $k) => "desa::desa.permissions.{$k}";

        $crud = ['view', 'create', 'update', 'delete'];

        $permissions->group('desa', $l('group'))
            ->resource('profil', ['update'], $l('profil'))
            ->resource('wilayah', $crud, $l('wilayah'))
            ->resource('perangkat', $crud, $l('perangkat'))
            ->resource('lembaga', $crud, $l('lembaga'))
            ->resource('kabar', ['view', 'create', 'update', 'delete', 'semua', 'terbit'], $l('kabar'))
            ->resource('kategori', $crud, $l('kategori'))
            ->resource('pengumuman', $crud, $l('pengumuman'))
            ->resource('agenda', $crud, $l('agenda'))
            ->resource('potensi', $crud, $l('potensi'))
            ->resource('umkm', $crud, $l('umkm'))
            ->resource('galeri', $crud, $l('galeri'))
            ->resource('apbdes', $crud, $l('apbdes'))
            ->resource('dokumen', $crud, $l('dokumen'))
            ->resource('penduduk', [...$crud, 'export'], $l('penduduk'))
            ->resource('surat', ['view', 'create', 'proses', 'ttd'], $l('surat'))
            ->resource('surat-jenis', $crud, $l('surat-jenis'))
            ->resource('pengaduan', ['view', 'update', 'delete'], $l('pengaduan'))
            ->resource('halaman', $crud, $l('halaman'))
            ->resource('laporan', ['view', 'export'], $l('laporan'))
            ->resource('settings', ['update'], $l('settings'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "desa::desa.roles.{$role}");
        }

        $permissions->grant(PermissionRegistry::ADMIN, 'desa.*')
            ->grant('sekretaris', ['desa.*', 'import-export.imports.create'])
            ->grant('kepala-desa', ['desa.wilayah.view', 'desa.perangkat.view', 'desa.lembaga.view', 'desa.kabar.view', 'desa.kabar.semua', 'desa.pengumuman.view', 'desa.agenda.view', 'desa.potensi.view', 'desa.umkm.view', 'desa.galeri.view', 'desa.apbdes.view', 'desa.dokumen.view', 'desa.penduduk.view', 'desa.surat.view', 'desa.surat.ttd', 'desa.surat-jenis.view', 'desa.pengaduan.view', 'desa.halaman.view', 'desa.laporan.view', 'desa.laporan.export'])
            ->grant('operator', ['desa.profil.update', 'desa.wilayah.*', 'desa.perangkat.*', 'desa.lembaga.*', 'desa.kabar.*', 'desa.kategori.*', 'desa.pengumuman.*', 'desa.agenda.*', 'desa.potensi.*', 'desa.umkm.*', 'desa.galeri.*', 'desa.dokumen.*', 'desa.halaman.*'])
            ->grant('pelayanan', ['desa.wilayah.view', 'desa.penduduk.view', 'desa.penduduk.create', 'desa.penduduk.update', 'import-export.imports.create', 'desa.surat.view', 'desa.surat.create', 'desa.surat.proses', 'desa.surat-jenis.view', 'desa.pengaduan.view', 'desa.pengaduan.update', 'desa.laporan.view'])
            ->grant('penulis', ['desa.kabar.view', 'desa.kabar.create', 'desa.kabar.update', 'desa.kabar.delete', 'desa.kategori.view']);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('desa', 'desa::desa.menu.group_desa', 90)
            ->group('desa-situs', 'desa::desa.menu.group_situs', 100)
            ->group('desa-transparansi', 'desa::desa.menu.group_transparansi', 105)
            ->group('desa-layanan', 'desa::desa.menu.group_layanan', 110)
            ->group('desa-laporan', 'desa::desa.menu.group_laporan', 120);

        $items = [
            // key => [icon, route, permission, group, order]
            'profil' => ['landmark', 'profil', 'desa.profil.update', 'desa', 10],
            'wilayah' => ['map', 'wilayah', 'desa.wilayah.view', 'desa', 20],
            'perangkat' => ['users', 'perangkat', 'desa.perangkat.view', 'desa', 30],
            'lembaga' => ['building-2', 'lembaga', 'desa.lembaga.view', 'desa', 40],
            'pengurus' => ['id-card', 'pengurus', 'desa.lembaga.view', 'desa', 50],
            'kabar' => ['newspaper', 'kabar', 'desa.kabar.view', 'desa-situs', 10],
            'kategori' => ['folder', 'kategori', 'desa.kategori.view', 'desa-situs', 20],
            'pengumuman' => ['megaphone', 'pengumuman', 'desa.pengumuman.view', 'desa-situs', 30],
            'agenda' => ['calendar-days', 'agenda', 'desa.agenda.view', 'desa-situs', 40],
            'potensi' => ['mountain', 'potensi', 'desa.potensi.view', 'desa-situs', 50],
            'potensi-kategori' => ['shapes', 'potensi-kategori', 'desa.potensi.view', 'desa-situs', 55],
            'umkm' => ['store', 'umkm', 'desa.umkm.view', 'desa-situs', 60],
            'produk' => ['package', 'produk', 'desa.umkm.view', 'desa-situs', 65],
            'album' => ['images', 'album', 'desa.galeri.view', 'desa-situs', 70],
            'video' => ['video', 'video', 'desa.galeri.view', 'desa-situs', 75],
            'halaman' => ['file-type', 'halaman', 'desa.halaman.view', 'desa-situs', 80],
            'apbdes' => ['wallet', 'apbdes', 'desa.apbdes.view', 'desa-transparansi', 10],
            'apbdes-baris' => ['list-ordered', 'apbdes-baris', 'desa.apbdes.view', 'desa-transparansi', 20],
            'dokumen' => ['file-text', 'dokumen', 'desa.dokumen.view', 'desa-transparansi', 30],
            'surat' => ['file-text', 'surat', 'desa.surat.view', 'desa-layanan', 5],
            'pengaduan' => ['message-square-warning', 'pengaduan', 'desa.pengaduan.view', 'desa-layanan', 7],
            'penduduk' => ['contact', 'penduduk', 'desa.penduduk.view', 'desa-layanan', 10],
            'surat-jenis' => ['files', 'surat-jenis', 'desa.surat-jenis.view', 'desa-layanan', 20],
            'laporan' => ['chart-column', 'laporan', 'desa.laporan.view', 'desa-laporan', 10],
        ];
        foreach ($items as $key => [$icon, $route, $permission, $group, $order]) {
            $menu->item('desa-'.$key)->label("desa::desa.menu.{$key}")->icon($icon)
                ->route("dk.desa.admin.{$route}")->can($permission)->group($group)->order($order);
        }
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
            })
            ->card('layanan', $l('layanan.label'), function (Card $c) use ($l) {
                $c->description($l('layanan.description'));
                $c->toggle('online')->label($l('layanan.online'))->help($l('layanan.online_help'))->default(true);
                $c->text('format_nomor')->label($l('layanan.format_nomor'))->help($l('layanan.format_nomor_help'))->default(Surat\Nomor::FORMAT)->rules('required|string|max:80');
                $c->select('urut')->label($l('layanan.urut'))->options(['jenis' => $l('layanan.urut_jenis'), 'global' => $l('layanan.urut_global')])->default('jenis')->rules('required|in:jenis,global');
                $c->number('digit_urut')->label($l('layanan.digit_urut'))->default(3)->rules('required|integer|min:1|max:6');
                $c->keywords(['surat', 'letter', 'nomor', 'number', 'layanan', 'service', 'online']);
            })
            ->card('pengaduan', $l('pengaduan.label'), function (Card $c) use ($l) {
                $c->description($l('pengaduan.description'));
                $c->toggle('aktif')->label($l('pengaduan.aktif'))->help($l('pengaduan.aktif_help'))->default(true);
                $c->toggle('tampil_publik')->label($l('pengaduan.tampil_publik'))->help($l('pengaduan.tampil_publik_help'))->default(true);
                $c->keywords(['pengaduan', 'complaint', 'aduan', 'keluhan', 'laporan warga']);
            })
            ->card('statistik', $l('statistik.label'), function (Card $c) use ($l) {
                $c->description($l('statistik.description'));
                foreach (Statistik\Statistik::KATEGORI as $k) {
                    $c->toggle('tampil_'.$k)->label("desa::desa.statistik.kategori_{$k}")->default(true);
                }
                $c->keywords(['statistik', 'statistics', 'penduduk', 'population', 'demografi']);
            });
    }

    public function widgets(WidgetRegistry $widgets): void
    {
        $widgets->widget('desa.layanan')->view('desa::widgets.layanan')->width(2)->order(4)->can(['desa.surat.view', 'desa.pengaduan.view', 'desa.penduduk.view']);
        $widgets->widget('desa.konten')->view('desa::widgets.konten')->width(1)->order(5)->can('desa.kabar.view');
    }

    public function notifications(NotificationRegistry $notifications): void
    {
        $notifications->type('desa.surat.masuk', 'desa::desa.surat.notify.type_masuk')->group('desa');
        $notifications->type('desa.surat.ttd', 'desa::desa.surat.notify.type_ttd')->group('desa');
        $notifications->type('desa.pengaduan.masuk', 'desa::desa.pengaduan.notify.type_masuk')->group('desa');
    }
}
