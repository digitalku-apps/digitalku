<?php

use App\Desa\Galeri\Models\Album;
use App\Desa\Install\DemoSeeder;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Potensi\Models\Umkm;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('ships valid village themes', function () {
    $themes = app(ThemeManager::class);
    foreach (['asri', 'modern', 'minimal', 'pesisir', 'tani', 'wisata'] as $name) {
        $theme = $themes->find($name);
        expect($theme)->not->toBeNull()
            ->and($theme->app)->toBe('app-webdesa')
            ->and($themes->errors($theme))->toBe([]);
    }
});

it('renders every public page in every theme with the attribution footer', function (string $name) {
    Storage::fake('public');
    Storage::fake('local');
    Notification::fake();
    desaUser('pelayanan');
    (new DemoSeeder)->setContainer(app())->__invoke();
    app(ThemeManager::class)->activate($name);
    $this->app->forgetScopedInstances();

    $kabar = Kabar::query()->latest('diterbitkan_at')->firstOrFail();
    $this->get('/')->assertOk()->assertSee('wd '.$name, false)->assertSee('data-home-hero', false)->assertSee('data-home-layanan', false)
        ->assertSee('data-home-statistik', false)->assertSee('data-home-potensi', false)->assertSee('data-home-galeri', false)
        ->assertSee('data-home-kabar', false)->assertSee('data-home-agenda', false)->assertSee('data-desa-sematan', false)->assertSee('Powered by');
    $this->get('/kabar')->assertOk()->assertSee('data-kabar="', false)->assertSee($kabar->judul);
    $this->get('/kabar/'.$kabar->slug)->assertOk()->assertSee('data-kabar-detail="'.$kabar->id.'"', false)->assertSee('data-terkait', false)->assertSee('Powered by');

    foreach (['/profil', '/pemerintahan', '/lembaga', '/lembaga/'.Lembaga::query()->value('slug'), '/pengumuman', '/agenda', '/potensi',
        '/potensi/'.Potensi::query()->value('slug'), '/umkm', '/umkm/'.Umkm::query()->value('slug'), '/galeri', '/galeri/'.Album::query()->value('slug'),
        '/transparansi', '/transparansi/dokumen', '/statistik', '/layanan', '/layanan/surat', '/pengaduan', '/pengaduan/buat', '/halaman/tentang-situs', '/kontak'] as $url) {
        $this->get($url)->assertOk()->assertSee('wd '.$name, false)->assertSee('Powered by');
    }
})->with(['asri', 'modern', 'minimal', 'pesisir', 'tani', 'wisata']);
