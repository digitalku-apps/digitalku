<?php

use App\Desa\Galeri\Models\Album;
use App\Desa\Install\DemoSeeder;
use App\Desa\Install\DesaStep;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Potensi\Models\Umkm;
use App\Desa\Profil\Models\Profil;
use App\Desa\Profil\Models\Wilayah;
use App\Desa\Surat\Models\Surat;
use App\Desa\Transparansi\Models\Apbdes;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Modules\Installer\Demo\Demo;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Installer\Steps\Context;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

it('adds the village step right after the identity step, and the demo seeder', function () {
    $registry = app(InstallerRegistry::class);
    $keys = array_values(array_map(fn ($s) => $s->key(), $registry->steps()));

    expect(array_search('desa_identitas', $keys, true))->toBe(array_search('identity', $keys, true) + 1)
        ->and($registry->seeders())->toContain(DemoSeeder::class);
});

it('saves the village identity and head, and activates the chosen theme', function () {
    $context = new Context;
    $input = ['jenis' => 'desa', 'kecamatan' => 'Cisarua', 'kabupaten' => 'Kabupaten Bogor', 'provinsi' => 'Jawa Barat', 'alamat' => 'Jl. Raya 1',
        'telepon' => '0251-123', 'email' => 'kantor@desa.test', 'kepala_desa' => 'H. Sukarman', 'theme' => 'modern'];
    (new DesaStep)->handle($input, $context);

    expect(setting('desa.profil.kecamatan'))->toBe('Cisarua')
        ->and(setting('general.identity.email'))->toBe('kantor@desa.test')
        ->and(setting('seo.organization.type'))->toBe('GovernmentOrganization')
        ->and(Perangkat::kepalaDesa()?->nama)->toBe('H. Sukarman')
        ->and(Perangkat::kepalaDesa()?->jabatan)->toBe('Kepala Desa')
        ->and(app(ThemeManager::class)->current()?->name)->toBe('modern')
        ->and((new DesaStep)->rules($context)['theme'])->toContain('in:asri,modern,minimal,pesisir,tani,wisata');

    // Running it again renames the head instead of adding a second one.
    (new DesaStep)->handle(['kepala_desa' => 'Hj. Aminah', 'theme' => 'asri'] + $input, $context);
    expect(Perangkat::query()->where('kepala_desa', true)->pluck('nama')->all())->toBe(['Hj. Aminah'])
        ->and(app(ThemeManager::class)->current()?->name)->toBe('asri');
});

it('creates a silent demo village and removes it completely, files included', function () {
    Storage::fake('public');
    Storage::fake('local');
    Notification::fake();
    $mine = Kabar::query()->create(['judul' => 'Kabar Saya', 'slug' => 'kabar-saya', 'isi' => '<p>x</p>', 'status' => Kabar::TERBIT, 'diterbitkan_at' => now()->subDay()]);
    Perangkat::query()->create(['nama' => 'H. Sukarman', 'jabatan' => 'Kepala Desa', 'kepala_desa' => true, 'aktif' => true]);
    desaUser('pelayanan');

    app(Demo::class)->recording(fn () => (new DemoSeeder)->setContainer(app())->__invoke());

    expect(Kabar::query()->count())->toBe(16)
        ->and(Penduduk::query()->count())->toBeGreaterThanOrEqual(200)
        ->and(Wilayah::query()->tingkat(Wilayah::RT)->count())->toBe(12)
        ->and(Perangkat::query()->where('kepala_desa', true)->count())->toBe(1)
        ->and(Lembaga::query()->count())->toBe(4)
        ->and(Potensi::query()->count())->toBe(4)
        ->and(Umkm::query()->count())->toBe(4)
        ->and(Album::query()->count())->toBe(2)
        ->and(Apbdes::query()->count())->toBe(2)
        ->and(Surat::query()->where('status', Surat::SELESAI)->count())->toBe(2)
        ->and(Pengaduan::query()->publik()->count())->toBe(3)
        ->and(Profil::data()->foto_kantor)->not->toBeNull();
    // Fictitious NIKs only (region code 3201 99), stored encrypted.
    expect(Penduduk::query()->get()->every(fn (Penduduk $p) => str_starts_with($p->nik, '320199') && strlen($p->nik) === 16))->toBeTrue();
    Storage::disk('public')->assertExists(Kabar::query()->whereKeyNot($mine->id)->first()->gambar);
    Notification::assertNothingSent();

    $this->get('/')->assertOk()->assertSee('Curug Cikaso')->assertSee('data-home-statistik', false);
    $this->get('/statistik')->assertOk();
    $this->get('/pengaduan')->assertOk()->assertSee('Lampu jalan mati');

    app(Demo::class)->remove();

    expect(Kabar::query()->pluck('id')->all())->toBe([$mine->id])
        ->and(Perangkat::query()->pluck('nama')->all())->toBe(['H. Sukarman'])
        ->and(Penduduk::query()->count())->toBe(0)
        ->and(Wilayah::query()->count())->toBe(0)
        ->and(Surat::query()->count())->toBe(0)
        ->and(Lembaga::query()->count())->toBe(0)
        ->and(Apbdes::query()->count())->toBe(0)
        ->and(Kategori::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('desa/kabar'))->toBe([])
        ->and(Storage::disk('public')->allFiles('desa/galeri'))->toBe([])
        ->and(Storage::disk('local')->allFiles('desa'))->toBe([])
        // The village profile stays: it belongs to the village, not to the demo.
        ->and(Profil::data()->exists)->toBeTrue();
});
