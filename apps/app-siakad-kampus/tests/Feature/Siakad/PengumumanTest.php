<?php

use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Pengumuman\Livewire\PengumumanForm;
use App\Siakad\Pengumuman\Livewire\PengumumanTable;
use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Pengumuman\Notifications\PengumumanBaru;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => app()->setLocale('id'));

it('sends an announcement to the matching students only and shows it to them', function () {
    Notification::fake();
    $p1 = prodi('55201');
    $p2 = prodi('57201');
    $tepat = akunUntuk(mahasiswa('2501', $p1->id, ['angkatan' => 2025]));
    $angkatanLain = akunUntuk(mahasiswa('2401', $p1->id, ['angkatan' => 2024]));
    $prodiLain = akunUntuk(mahasiswa('2502', $p2->id, ['angkatan' => 2025]));
    $dosen = akunUntuk(Dosen::create(['nidn' => '0011223344', 'nama' => 'Dosen A', 'prodi_id' => $p1->id]));

    Livewire::actingAs(siakadUser('baak'))->test(PengumumanForm::class)
        ->set('data.judul', 'Jadwal UTS')->set('data.isi', "UTS mulai Senin.\nSiapkan kartu ujian.")
        ->set('data.prodi_id', (string) $p1->id)->set('data.angkatan', 2025)->set('data.peran', 'mahasiswa')
        ->call('submit')->assertHasNoErrors();

    $p = Pengumuman::withoutDataScope()->firstOrFail();
    expect($p->dikirim_at)->not->toBeNull()
        ->and(abs($p->terbit_at->diffInMinutes(now())))->toBeLessThan(2); // default "now" in the user's timezone
    Notification::assertSentTo($tepat, PengumumanBaru::class);
    Notification::assertNotSentTo([$angkatanLain, $prodiLain, $dosen], PengumumanBaru::class);

    $this->actingAs($tepat)->get(route('dk.admin.dashboard'))->assertOk()->assertSee('data-siakad-widget="pengumuman"', false)->assertSee('Jadwal UTS');
    $this->actingAs($tepat)->get(route('dk.siakad.admin.pengumuman.baca'))->assertOk()->assertSee('Siapkan kartu ujian.');
    $this->actingAs($prodiLain)->get(route('dk.siakad.admin.pengumuman.baca'))->assertOk()->assertDontSee('Jadwal UTS');
    $this->actingAs($dosen)->get(route('dk.admin.dashboard'))->assertOk()->assertDontSee('Jadwal UTS');
    $this->actingAs($tepat)->get(route('dk.siakad.admin.pengumuman'))->assertForbidden();
});

it('waits for the publish time and hides expired announcements', function () {
    Notification::fake();
    $p = prodi('55201');
    $mhs = akunUntuk(mahasiswa('2501', $p->id));
    $nanti = Pengumuman::create(['judul' => 'Libur', 'isi' => 'Kampus libur.', 'terbit_at' => now()->addDay()]);
    Pengumuman::create(['judul' => 'Lama', 'isi' => 'Sudah lewat.', 'terbit_at' => now()->subWeek(), 'berakhir' => now()->subDay()->toDateString()]);

    $this->artisan('siakad:pengumuman-kirim')->assertSuccessful();
    Notification::assertNothingSent();
    $this->actingAs($mhs)->get(route('dk.siakad.admin.pengumuman.baca'))->assertDontSee('Libur')->assertDontSee('Sudah lewat.');

    $this->travel(2)->days();
    $this->artisan('siakad:pengumuman-kirim')->assertSuccessful();
    $this->artisan('siakad:pengumuman-kirim')->assertSuccessful(); // never twice
    Notification::assertSentToTimes($mhs, PengumumanBaru::class, 1);
    expect($nanti->refresh()->dikirim_at)->not->toBeNull();
    $this->actingAs($mhs)->get(route('dk.siakad.admin.pengumuman.baca'))->assertSee('Kampus libur.');
});

it('makes a kaprodi address their own program and keeps other programs\' announcements out of reach', function () {
    $p1 = prodi('55201');
    $p2 = prodi('57201');
    Pengumuman::create(['judul' => 'Untuk SI', 'isi' => '…', 'prodi_id' => $p2->id, 'terbit_at' => now()]);
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$p1->id]]);

    Livewire::actingAs($kaprodi)->test(PengumumanForm::class)
        ->set('data.judul', 'Semua')->set('data.isi', 'x')->call('submit')->assertHasErrors('data.prodi_id')
        ->set('data.prodi_id', (string) $p2->id)->call('submit')->assertHasErrors('data.prodi_id')
        ->set('data.prodi_id', (string) $p1->id)->set('data.terbit_at', '2026-12-10T08:00')->set('data.berakhir', '2026-12-09')->call('submit')->assertHasErrors('data.berakhir')
        ->set('data.berakhir', '2026-12-10')->call('submit')->assertHasNoErrors(); // same day is fine

    Livewire::actingAs($kaprodi)->test(PengumumanTable::class)->assertSee('Semua')->assertDontSee('Untuk SI');
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.pengumuman'))->assertOk();
});
