<?php

use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Pmb\Livewire\GelombangForm;
use App\Siakad\Pmb\Livewire\PendaftarDetail;
use App\Siakad\Pmb\Livewire\PendaftarTable;
use App\Siakad\Pmb\Models\Gelombang;
use App\Siakad\Pmb\Models\Pendaftar;
use App\Siakad\Pmb\Notifications\StatusPendaftaran;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('id');
    Notification::fake();
    Storage::fake('local');
    RateLimiter::clear('siakad-pmb:127.0.0.1');
});

function gelombangBuka(array $attributes = []): Gelombang
{
    return Gelombang::create($attributes + ['nama' => 'Gelombang 1', 'angkatan' => 2027, 'mulai' => now()->subDay(), 'selesai' => now()->addMonth(), 'biaya' => 250000, 'aktif' => true]);
}

/** @return array<string, mixed> */
function isianPmb(int $prodi1, ?int $prodi2 = null, array $override = []): array
{
    return $override + ['nama' => 'Citra Calon', 'email' => 'citra@example.test', 'telepon' => '0812 3456 789', 'jenis_kelamin' => 'P',
        'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2008-05-17', 'alamat' => 'Jl. Merdeka 1', 'nama_ibu' => 'Ibu Citra',
        'asal_sekolah' => 'SMA 1 Bandung', 'tahun_lulus' => 2026, 'prodi1_id' => $prodi1, 'prodi2_id' => $prodi2, 'kelas_program' => 'reguler', 'setuju' => '1'];
}

it('shows the public form only while a wave is open, in every theme', function (?string $theme) {
    settings()->set(ThemeManager::SETTING, $theme);
    app(ThemeManager::class)->refresh();
    prodi('55201');

    $this->get('/pmb')->assertOk()->assertSee('Pendaftaran sedang ditutup');
    $this->get('/')->assertDontSee(route('situs.pmb'), false);

    gelombangBuka();
    $this->get('/pmb')->assertOk()->assertSee('Gelombang 1')->assertSee('Rp250.000')->assertSee('name="prodi1_id"', false)->assertSee('Prodi 55201');
    $this->get('/')->assertSee(route('situs.pmb'), false);
    $this->get('/en/pmb')->assertOk()->assertSee('New Student Registration');
    $this->get('/pmb/status')->assertOk()->assertSee('Cek status pendaftaran');
})->with([null, 'classic', 'modern', 'minimal', 'portal', 'executive', 'admission']);

it('registers an applicant with private files, numbers them and lets them check the status', function () {
    $a = prodi('55201');
    $b = prodi('57201');
    $g = gelombangBuka();

    $this->post('/pmb', isianPmb($a->id, $b->id, [
        'foto' => UploadedFile::fake()->image('foto.jpg'),
        'ijazah' => UploadedFile::fake()->create('ijazah.pdf', 200, 'application/pdf'),
    ]))->assertRedirect('/pmb/status?nomor=PMB2027-0001')->assertSessionHas('pmb_terdaftar', 'PMB2027-0001');

    $p = Pendaftar::withoutDataScope()->sole();
    expect($p->nomor)->toBe('PMB2027-0001')->and($p->status)->toBe(Pendaftar::BARU)->and($p->gelombang_id)->toBe($g->id);
    Storage::disk('local')->assertExists([(string) $p->berkas_foto, (string) $p->berkas_ijazah]);
    Notification::assertSentOnDemand(StatusPendaftaran::class);

    $this->post('/pmb', isianPmb($a->id, null, ['nama' => 'Dodi', 'email' => 'dodi@example.test']))->assertRedirect();
    expect(Pendaftar::withoutDataScope()->where('nama', 'Dodi')->value('nomor'))->toBe('PMB2027-0002');

    // Validation: same program twice, missing declaration, inactive program.
    $this->post('/pmb', isianPmb($a->id, $a->id, ['setuju' => null]))->assertSessionHasErrors(['prodi2_id', 'setuju']);
    // The honeypot quietly drops bots.
    $this->post('/pmb', isianPmb($a->id, null, ['situs_web' => 'http://spam.test']))->assertRedirect('/pmb');
    expect(Pendaftar::withoutDataScope()->count())->toBe(2);

    $this->get('/pmb/status?nomor=PMB2027-0001&tanggal_lahir=2008-05-17')->assertOk()->assertSee('Citra Calon')->assertSee('Baru');
    $this->get('/pmb/status?nomor=PMB2027-0001&tanggal_lahir=2008-05-18')->assertOk()->assertSee('Data tidak ditemukan')->assertDontSee('Citra Calon');

    $g->update(['aktif' => false]);
    $this->post('/pmb', isianPmb($a->id))->assertNotFound();
});

it('limits registrations per address', function () {
    $a = prodi('55201');
    gelombangBuka();
    foreach (range(1, 5) as $i) {
        $this->post('/pmb', isianPmb($a->id, null, ['email' => "c{$i}@example.test"]))->assertRedirect();
    }
    $this->post('/pmb', isianPmb($a->id))->assertSessionHasErrors('nama');
    expect(Pendaftar::withoutDataScope()->count())->toBe(5);
});

it('lets staff verify, accept into a choice and enrol the applicant as a student', function () {
    $a = prodi('55201');
    $b = prodi('57201');
    gelombangBuka();
    $this->post('/pmb', isianPmb($a->id, $b->id, ['ijazah' => UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf')]));
    $p = Pendaftar::withoutDataScope()->sole();
    $baak = siakadUser('baak');

    $this->actingAs($baak)->get(route('dk.siakad.admin.pmb'))->assertOk()->assertSee('Pendaftar PMB');
    Livewire::actingAs($baak)->test(PendaftarTable::class)->assertSee('PMB2027-0001')->assertSee('Citra Calon');
    $this->actingAs($baak)->get(route('dk.siakad.admin.pmb.show', $p->id))->assertOk()->assertSee('Citra Calon')->assertSee('SMA 1 Bandung');
    $this->actingAs($baak)->get(route('dk.siakad.admin.pmb.berkas', [$p->id, 'ijazah']))->assertOk();
    $this->actingAs($baak)->get(route('dk.siakad.admin.pmb.berkas', [$p->id, 'foto']))->assertNotFound();

    $c = Livewire::actingAs($baak)->test(PendaftarDetail::class, ['pendaftarId' => $p->id]);
    $c->call('jadikanMahasiswa')->assertSet('error', __('siakad::siakad.pmb.wrong_status'));
    $c->call('verifikasi')->assertSet('error', null);
    expect($p->fresh()->status)->toBe(Pendaftar::DIVERIFIKASI);

    $c->set('prodi', (string) prodi('61201')->id)->call('terima')->assertSet('error', __('siakad::siakad.pmb.prodi_not_chosen'));
    $c->set('prodi', (string) $b->id)->set('catatan', 'Daftar ulang 1 Agustus')->call('terima')->assertSet('error', null);
    $p->refresh();
    expect($p->status)->toBe(Pendaftar::DITERIMA)->and($p->prodi_diterima_id)->toBe($b->id)->and($p->catatan)->toBe('Daftar ulang 1 Agustus');
    Notification::assertSentOnDemandTimes(StatusPendaftaran::class, 2);

    $c->assertSet('nim', '202757201001');
    $c->call('jadikanMahasiswa')->assertSet('error', null)->assertDispatched('siakad-credentials');
    $m = Mahasiswa::withoutDataScope()->where('nim', '202757201001')->sole();
    expect($m->prodi_id)->toBe($b->id)->and($m->angkatan)->toBe(2027)->and($m->nama)->toBe('Citra Calon')->and($m->user_id)->not->toBeNull()
        ->and($p->fresh()->mahasiswa_id)->toBe($m->id);
    $c->call('jadikanMahasiswa')->assertSet('error', __('siakad::siakad.pmb.already_student'));

    $this->get('/pmb/status?nomor=PMB2027-0001&tanggal_lahir=2008-05-17')->assertSee('Diterima')->assertSee('Prodi 57201')->assertSee('Daftar ulang 1 Agustus');
});

it('refuses applicants and keeps them within the program scope', function () {
    $a = prodi('55201');
    $b = prodi('57201');
    gelombangBuka();
    $this->post('/pmb', isianPmb($a->id));
    $p = Pendaftar::withoutDataScope()->sole();

    $kaprodiLain = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodiLain, 'kaprodi', ['prodi' => [$b->id]]);
    $this->actingAs($kaprodiLain)->get(route('dk.siakad.admin.pmb.show', $p->id))->assertNotFound();
    $this->actingAs($kaprodiLain)->get(route('dk.siakad.admin.pmb.berkas', [$p->id, 'foto']))->assertNotFound();
    Livewire::actingAs($kaprodiLain)->test(PendaftarTable::class)->assertDontSee('PMB2027-0001');

    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$a->id]]);
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.pmb.show', $p->id))->assertOk();
    Livewire::actingAs($kaprodi)->test(PendaftarDetail::class, ['pendaftarId' => $p->id])->call('tolak')->assertForbidden(); // view only

    $this->actingAs(siakadUser('dosen'))->get(route('dk.siakad.admin.pmb'))->assertForbidden();
    $this->actingAs(siakadUser('mahasiswa'))->get(route('dk.siakad.admin.pmb.show', $p->id))->assertForbidden();

    Livewire::actingAs(siakadUser('baak'))->test(PendaftarDetail::class, ['pendaftarId' => $p->id])->set('catatan', 'Kuota penuh')->call('tolak');
    expect($p->fresh()->status)->toBe(Pendaftar::DITOLAK);
    $this->get('/pmb/status?nomor=PMB2027-0001&tanggal_lahir=2008-05-17')->assertSee('Tidak diterima')->assertSee('Kuota penuh');
});

it('manages admission waves and protects waves with applicants', function () {
    $admin = siakadUser('baak');
    $this->actingAs($admin)->get(route('dk.siakad.admin.pmb.gelombang'))->assertOk()->assertSee('Gelombang PMB');

    Livewire::actingAs($admin)->test(GelombangForm::class)->set('data.nama', 'Gelombang 2')->set('data.angkatan', 2027)
        ->set('data.mulai', '2027-03-01')->set('data.selesai', '2027-02-01')->call('submit')->assertHasErrors('data.selesai');
    Livewire::actingAs($admin)->test(GelombangForm::class)->set('data.nama', 'Gelombang 2')->set('data.angkatan', 2027)
        ->set('data.mulai', '2027-03-01')->set('data.selesai', '2027-04-30')->call('submit')->assertHasNoErrors();
    $g = Gelombang::query()->where('nama', 'Gelombang 2')->sole();
    expect($g->aktif)->toBeTrue()->and(Gelombang::terbuka())->toBeNull(); // not yet running

    $buka = gelombangBuka();
    Pendaftar::withoutDataScope()->forceCreate(['nomor' => 'PMB2027-0009', 'gelombang_id' => $buka->id, 'nama' => 'X', 'telepon' => '0812',
        'tanggal_lahir' => '2008-01-01', 'prodi1_id' => prodi('55201')->id, 'kelas_program' => 'reguler', 'status' => 'baru']);
    expect($buka->deletionBlocker())->not->toBeNull()->and($g->deletionBlocker())->toBeNull();
});
