<?php

use App\Siakad\Pengumuman\Models\Pengumuman;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => app()->setLocale('id'));

function pengumumanSitus(string $judul, array $attributes = []): Pengumuman
{
    return Pengumuman::withoutDataScope()->forceCreate(['judul' => $judul, 'isi' => "Isi {$judul}.\nBaris kedua.", 'publik' => true, 'terbit_at' => now()->subHour(), ...$attributes]);
}

function pakaiTheme(?string $name): void
{
    settings()->set(ThemeManager::SETTING, $name);
    app(ThemeManager::class)->refresh();
}

it('shows only public, published announcements on the website in every theme', function (?string $theme) {
    pakaiTheme($theme);
    $p = prodi('55201');
    mahasiswa('2501', $p->id);
    $publik = pengumumanSitus('Wisuda Periode I');
    $internal = pengumumanSitus('Rapat Dosen Internal', ['publik' => false]);
    $nanti = pengumumanSitus('Belum Terbit', ['terbit_at' => now()->addDay()]);
    $lewat = pengumumanSitus('Sudah Berakhir', ['terbit_at' => now()->subWeek(), 'berakhir' => now()->subDay()]);

    $this->get('/')->assertOk()->assertSee('Wisuda Periode I')->assertSee('Prodi 55201')
        ->assertDontSee('Rapat Dosen Internal')->assertDontSee('Belum Terbit')->assertDontSee('Sudah Berakhir')
        ->assertSee(route('situs.pengumuman.baca', $publik->id), false)->assertSee(route('dk.login'), false)->assertSee('Powered by');
    $this->get(route('situs.pengumuman'))->assertOk()->assertSee('Wisuda Periode I')->assertDontSee('Rapat Dosen Internal');
    $this->get(route('situs.pengumuman.baca', $publik->id))->assertOk()->assertSee('Baris kedua.');

    foreach ([$internal, $nanti, $lewat] as $hidden) {
        $this->get(route('situs.pengumuman.baca', $hidden->id))->assertNotFound();
    }
})->with([null, 'classic', 'modern', 'minimal']);

it('keeps the language prefix in the links of a non-default language', function () {
    pakaiTheme('modern');
    settings()->set('language.default.active', ['id', 'en']);
    $p = pengumumanSitus('Graduation');

    $this->get('/en/pengumuman')->assertOk()->assertSee('Announcements')
        ->assertSee(url('/en/pengumuman/'.$p->id), false);
    $this->get('/id')->assertStatus(301)->assertRedirect('/'); // the default language has no prefix
    $this->get('/id/pengumuman/'.$p->id)->assertStatus(301)->assertRedirect('/pengumuman/'.$p->id);
});

it('pages the announcement list', function () {
    pakaiTheme('classic');
    foreach (range(1, 12) as $i) {
        pengumumanSitus('Pengumuman ke-'.$i, ['terbit_at' => now()->subHours($i)]);
    }

    $this->get(route('situs.pengumuman'))->assertOk()->assertSee('Pengumuman ke-1')->assertDontSee('Pengumuman ke-11')->assertSee('Halaman 1 dari 2');
    $this->get(route('situs.pengumuman', ['page' => 2]))->assertOk()->assertSee('Pengumuman ke-12');
});
