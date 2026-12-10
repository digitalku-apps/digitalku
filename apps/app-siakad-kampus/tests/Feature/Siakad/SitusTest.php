<?php

use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Situs\Livewire\HalamanForm;
use App\Siakad\Situs\Models\Halaman;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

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
})->with([null, 'classic', 'modern', 'minimal', 'portal', 'executive', 'admission']);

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

it('publishes website pages with sanitized content, in the menu and per language', function (?string $theme) {
    pakaiTheme($theme);
    settings()->set('language.default.active', ['id', 'en']);
    $draf = Halaman::query()->where('slug', 'profil')->firstOrFail(); // seeded draft
    expect($draf->terbit)->toBeFalse();
    $this->get(route('situs.halaman', 'profil'))->assertNotFound();

    $draf->update(['terbit' => true, 'isi' => ['id' => '<h2>Visi</h2><p>Unggul</p><script>alert(1)</script>', 'en' => '<p>Excellent</p>']]);
    Halaman::query()->create(['slug' => 'sejarah', 'judul' => ['id' => 'Sejarah'], 'isi' => ['id' => '<p>Berdiri 1990</p>'], 'tampil_di_menu' => false]);

    $this->get('/')->assertOk()->assertSee(route('situs.halaman', 'profil'), false)->assertDontSee(route('situs.halaman', 'sejarah'), false)
        ->assertSee(route('situs.kontak'), false);
    $this->get(route('situs.halaman', 'profil'))->assertOk()->assertSee('<h2>Visi</h2>', false)->assertSee('Unggul')->assertDontSee('<script>alert(1)</script>', false);
    $this->get('/en/halaman/profil')->assertOk()->assertSee('Excellent')->assertSee('Profile');
    $this->get(route('situs.halaman', 'sejarah'))->assertOk()->assertSee('Berdiri 1990');
})->with([null, 'classic', 'modern', 'minimal', 'portal', 'executive', 'admission']);

it('lets admins manage pages and refuses reserved or taken addresses', function () {
    $admin = siakadUser('admin');
    $this->actingAs($admin)->get(route('dk.siakad.admin.halaman'))->assertOk()->assertSee('Halaman situs');
    $this->actingAs(siakadUser('dosen'))->get(route('dk.siakad.admin.halaman'))->assertForbidden();

    Livewire::actingAs($admin)->test(HalamanForm::class)
        ->set('data.judul.id', 'Visi & Misi')->set('data.isi.id', '<p>Isi <img src=x onerror=alert(1)></p>')->call('submit')->assertHasNoErrors();
    $h = Halaman::query()->where('slug', 'visi-misi')->firstOrFail();
    expect($h->getTranslation('isi', 'id'))->not->toContain('onerror');

    Livewire::actingAs($admin)->test(HalamanForm::class)->set('data.judul.id', 'X')->set('data.slug', 'kontak')->call('submit')->assertHasErrors('data.slug');
    Livewire::actingAs($admin)->test(HalamanForm::class)->set('data.judul.id', 'X')->set('data.slug', 'visi-misi')->call('submit')->assertHasErrors('data.slug');
    Livewire::actingAs($admin)->test(HalamanForm::class)->set('data.judul.id', 'Visi & Misi')->call('submit')->assertHasNoErrors();
    expect(Halaman::query()->where('slug', 'visi-misi-2')->exists())->toBeTrue();
});

it('shows the contact page from the identity and contact settings, with only safe map embeds', function (?string $theme) {
    pakaiTheme($theme);
    settings()->set('general.identity.name', 'Universitas Contoh');
    settings()->set('general.identity.address', 'Jl. Merdeka 1, Bandung');
    settings()->set('general.identity.phone', '022-123456');
    settings()->set('general.identity.email', 'info@contoh.ac.id');
    settings()->set('kampus.kontak.jam', ['id' => 'Senin–Jumat 08.00–16.00', 'en' => 'Mon–Fri 08:00–16:00']);
    settings()->set('kampus.kontak.whatsapp', '0812 3456 7890');
    settings()->set('kampus.kontak.peta', 'https://www.google.com/maps/embed?pb=abc');

    $this->get(route('situs.kontak'))->assertOk()->assertSee('Jl. Merdeka 1, Bandung')->assertSee('mailto:info@contoh.ac.id', false)
        ->assertSee('https://wa.me/6281234567890', false)->assertSee('Senin–Jumat 08.00–16.00')->assertSee('https://www.google.com/maps/embed?pb=abc', false);

    settings()->set('kampus.kontak.peta', 'https://evil.example/embed');
    $this->get(route('situs.kontak'))->assertOk()->assertDontSee('evil.example', false);
})->with([null, 'classic', 'modern', 'minimal', 'portal', 'executive', 'admission']);
