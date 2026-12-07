<?php

use App\Desa\Kabar\Livewire\KabarForm;
use App\Desa\Kabar\Livewire\KabarTable;
use App\Desa\Kabar\Livewire\PengumumanForm;
use App\Desa\Kabar\Models\Agenda;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Kabar\Models\Pengumuman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

function kabarTayang(string $judul, array $attributes = [], int $menit = 60): Kabar
{
    return Kabar::query()->create($attributes + [
        'judul' => $judul, 'slug' => Str::slug($judul), 'isi' => '<p>Isi '.$judul.'.</p>', 'ringkasan' => 'Ringkasan '.$judul,
        'status' => Kabar::TERBIT, 'diterbitkan_at' => now()->subMinutes($menit),
    ]);
}

it('shows the news admin pages to the right roles', function () {
    $this->actingAs(desaUser('operator'));
    foreach (['kabar', 'kategori', 'pengumuman', 'agenda'] as $page) {
        $this->get('/admin/desa/'.$page)->assertOk()->assertSee('data-desa-create', false)->assertSee(helpMark($page.'.help.table'), false);
    }
    $this->actingAs(desaUser('penulis'));
    $this->get('/admin/desa/kabar')->assertOk()->assertSee('data-desa-create', false);
    $this->get('/admin/desa/pengumuman')->assertForbidden();
    $this->actingAs(desaUser('pelayanan'));
    $this->get('/admin/desa/kabar')->assertForbidden();
});

it('lets writers keep drafts of their own news only, and publish when the village allows it', function () {
    $rina = desaUser('penulis');
    $this->actingAs($rina);
    Livewire::test(KabarForm::class)->set('data.judul', 'Kerja Bakti Bersama')->set('data.isi', '<p>Warga RT 01 bergotong royong.</p>')
        ->set('data.status', 'terbit')->call('submit')->assertHasNoErrors();
    $k = Kabar::query()->sole();
    expect($k->status)->toBe('draf')->and($k->penulis_id)->toBe($rina->id)->and($k->slug)->toBe('kerja-bakti-bersama')
        ->and($k->ringkasan)->toBe('Warga RT 01 bergotong royong.');

    // Another writer neither sees nor opens it.
    $this->actingAs(desaUser('penulis'));
    Livewire::test(KabarTable::class)->assertDontSee('Kerja Bakti Bersama');
    Livewire::test(KabarForm::class)->call('open', ['id' => $k->id])->assertForbidden();

    settings()->set('desa.kabar.terbit_sendiri', true);
    $this->actingAs($rina);
    Livewire::test(KabarForm::class)->call('open', ['id' => $k->id])->set('data.status', 'terbit')->call('submit')->assertHasNoErrors();
    expect($k->fresh()->status)->toBe('terbit')->and($k->fresh()->diterbitkan_at)->not->toBeNull();

    // Operators see and edit everything.
    $this->actingAs(desaUser('operator'));
    Livewire::test(KabarTable::class)->assertSee('Kerja Bakti Bersama');
});

it('schedules news and redirects old slugs', function () {
    $this->actingAs(desaUser('operator'));
    Livewire::test(KabarForm::class)->set('data.judul', 'Posyandu Balita')->set('data.status', 'terbit')
        ->set('data.diterbitkan_at', now()->addDay()->format('Y-m-d\TH:i'))->call('submit')->assertHasNoErrors();
    $k = Kabar::query()->sole();
    expect($k->terjadwal())->toBeTrue();
    auth()->logout();
    $this->get('/kabar/posyandu-balita')->assertNotFound();
    $this->get('/kabar')->assertDontSee('Posyandu Balita');

    $k->update(['diterbitkan_at' => now()->subMinute()]);
    $k->update(['slug' => 'posyandu-balita-desember']);
    $this->get('/kabar/posyandu-balita')->assertRedirect('/kabar/posyandu-balita-desember')->assertStatus(301);
    $this->get('/kabar/posyandu-balita-desember')->assertOk()->assertSee('data-kabar-detail="'.$k->id.'"', false)->assertSee('og:type', false);
});

it('lets staff preview drafts while the public gets a 404', function () {
    $k = kabarTayang('Rencana Rahasia', ['status' => Kabar::DRAF, 'diterbitkan_at' => null]);
    $this->get('/kabar/rencana-rahasia')->assertNotFound();
    $this->actingAs(desaUser('operator'))->get('/kabar/rencana-rahasia')->assertOk()->assertSee('data-pratinjau', false)->assertSee('noindex', false);
    $this->actingAs(desaUser('penulis'))->get('/kabar/rencana-rahasia')->assertNotFound();
});

it('lists news per category, on the home page and in the RSS feed', function () {
    $kat = Kategori::query()->create(['nama' => 'Pembangunan', 'slug' => 'pembangunan']);
    kabarTayang('Jalan Desa Diaspal', ['kategori_id' => $kat->id]);
    kabarTayang('Lomba Agustusan');
    kabarTayang('Masih Draf', ['status' => Kabar::DRAF]);

    $this->get('/')->assertOk()->assertSee('data-home-kabar', false)->assertSee('Jalan Desa Diaspal')->assertDontSee('Masih Draf');
    $this->get('/kabar')->assertOk()->assertSee('Lomba Agustusan')->assertSee('/kabar/kategori/pembangunan', false);
    $this->get('/kabar/kategori/pembangunan')->assertOk()->assertSee('Jalan Desa Diaspal')->assertDontSee('Lomba Agustusan');
    $this->get('/rss')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertSee('<title>Jalan Desa Diaspal</title>', false)->assertDontSee('Masih Draf');
});

it('shows announcements only during their period, pinned ones on every page', function () {
    $this->actingAs(desaUser('operator'));
    Livewire::test(PengumumanForm::class)->set('data.judul', 'Pembagian BLT')->set('data.mulai', now()->toDateString())
        ->set('data.selesai', now()->subDay()->toDateString())->call('submit')->assertHasErrors('data.selesai');
    Livewire::test(PengumumanForm::class)->set('data.judul', 'Pembagian BLT')->set('data.mulai', now()->toDateString())
        ->set('data.disematkan', true)->call('submit')->assertHasNoErrors();
    Pengumuman::query()->create(['judul' => 'Sudah Lewat', 'mulai' => now()->subDays(10), 'selesai' => now()->subDays(2)]);
    Pengumuman::query()->create(['judul' => 'Belum Mulai', 'mulai' => now()->addDays(3)]);
    auth()->logout();

    $this->get('/pengumuman')->assertOk()->assertSee('Pembagian BLT')->assertDontSee('Sudah Lewat')->assertDontSee('Belum Mulai');
    $this->get('/profil')->assertOk()->assertSee('data-desa-sematan', false)->assertSee('Pembagian BLT');
});

it('splits events into upcoming and past', function () {
    Agenda::query()->create(['judul' => 'Musyawarah Desa', 'mulai' => now()->addDays(2), 'lokasi' => 'Balai Desa']);
    Agenda::query()->create(['judul' => 'Kerja Bakti Lalu', 'mulai' => now()->subDays(5)]);
    Agenda::query()->create(['judul' => 'Pameran Berjalan', 'mulai' => now()->subDay(), 'selesai' => now()->addDay()]);

    $this->get('/agenda')->assertOk()->assertSeeInOrder(['Pameran Berjalan', 'Musyawarah Desa', 'Kerja Bakti Lalu']);
    $this->get('/')->assertOk()->assertSee('data-home-agenda', false)->assertSee('Balai Desa')->assertDontSee('Kerja Bakti Lalu');
});
