<?php

use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Surat\Livewire\SuratBaru;
use App\Desa\Surat\Livewire\SuratProses;
use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Models\Surat;
use App\Desa\Surat\Notifications\SuratMasuk;
use App\Desa\Surat\Notifications\SuratMenungguTtd;
use App\Desa\Surat\Notifications\SuratWarga;
use App\Desa\Surat\Templat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
    Storage::fake('local');
    Cache::flush();
});

function pemohon(array $attributes = []): Penduduk
{
    return Penduduk::query()->create($attributes + [
        'nik' => '3201010101900001', 'nama' => 'Siti Aminah', 'jenis_kelamin' => 'P', 'tempat_lahir' => 'Bogor',
        'tanggal_lahir' => '1990-01-01', 'pekerjaan' => 'pedagang', 'agama' => 'islam', 'status_perkawinan' => 'kawin',
    ]);
}

function kepalaDesa(): Perangkat
{
    return Perangkat::query()->create(['nama' => 'H. Sukarman', 'jabatan' => 'Kepala Desa', 'kepala_desa' => true, 'aktif' => true]);
}

function jenis(string $kode): JenisSurat
{
    return JenisSurat::query()->where('kode', $kode)->sole();
}

it('ships the default letter types and limits the admin pages', function () {
    expect(JenisSurat::query()->count())->toBe(8)->and(jenis('SKTM')->perlu_ttd)->toBeTrue()->and(jenis('SKD')->daftarIsian()[0]['kunci'])->toBe('keperluan');

    $this->actingAs(desaUser('pelayanan'));
    $this->get('/admin/desa/surat')->assertOk()->assertSee('data-desa-create', false)->assertSee(helpMark('surat.help.table'), false);
    $this->get('/admin/desa/surat-jenis')->assertOk()->assertDontSee('data-desa-create', false);
    $this->actingAs(desaUser('sekretaris'));
    $this->get('/admin/desa/surat-jenis')->assertOk()->assertSee('data-desa-create', false);
    foreach (['operator', 'penulis'] as $role) {
        $this->actingAs(desaUser($role));
        $this->get('/admin/desa/surat')->assertForbidden();
    }
});

it('verifies residents without revealing anything, then takes the request', function () {
    Notification::fake();
    $p = pemohon();
    desaUser('pelayanan');

    $this->get('/layanan')->assertOk()->assertSee('data-layanan-jenis', false)->assertSee('Surat Keterangan Domisili');
    $this->get('/layanan/surat?jenis=surat-keterangan-domisili')->assertOk()->assertSee('data-form-verifikasi', false);

    // Wrong date of birth and unknown NIK give the same message; no name leaks.
    foreach ([['3201010101900001', '1991-01-01'], ['3201010101909999', '1990-01-01']] as [$nik, $lahir]) {
        $this->post('/layanan/surat/verifikasi', ['nik' => $nik, 'tanggal_lahir' => $lahir, 'jenis' => 'surat-keterangan-domisili'])
            ->assertRedirect()->assertSessionHasErrors(['nik' => __('desa::desa.situs.verifikasi_gagal')]);
        $this->get('/layanan/surat')->assertSee('data-form-verifikasi', false)->assertDontSee('Siti');
    }
    // Residents who moved away cannot apply.
    $p->update(['status' => 'pindah']);
    $this->post('/layanan/surat/verifikasi', ['nik' => '3201010101900001', 'tanggal_lahir' => '1990-01-01', 'jenis' => 'surat-keterangan-domisili'])->assertSessionHasErrors('nik');
    $p->update(['status' => 'hidup']);

    $this->post('/layanan/surat/verifikasi', ['nik' => '3201 0101 0190 0001', 'tanggal_lahir' => '1990-01-01', 'jenis' => 'surat-keterangan-domisili'])->assertSessionHasNoErrors();
    $this->get('/layanan/surat')->assertOk()->assertSee('data-form-surat', false)->assertSee('Siti Aminah');
    $this->post('/layanan/surat/kirim', ['isian' => []])->assertSessionHasErrors('isian.keperluan');
    $this->post('/layanan/surat/kirim', [
        'isian' => ['keperluan' => 'Melamar kerja'], 'email' => 'siti@x.test',
        'lampiran' => [UploadedFile::fake()->createWithContent('ktp.pdf', '%PDF-1.4 ktp')],
    ])->assertRedirect('/layanan/surat/terkirim');

    $s = Surat::query()->sole();
    expect($s->status)->toBe('diajukan')->and($s->isian)->toBe(['keperluan' => 'Melamar kerja'])->and($s->lampiran)->toHaveCount(1);
    Storage::disk('local')->assertExists($s->lampiran[0]);
    $this->get('/layanan/surat/terkirim')->assertOk()->assertSee($s->kode);
    Notification::assertSentTo(User::query()->whereHas('roles', fn ($q) => $q->where('name', 'pelayanan'))->get(), SuratMasuk::class);

    // The status page shows type and status only.
    $this->get('/layanan/surat/status?kode='.$s->kode)->assertOk()->assertSee('data-status-surat="diajukan"', false)
        ->assertSee('Surat Keterangan Domisili')->assertDontSee('Siti')->assertDontSee('Melamar kerja');
    $this->get('/layanan/surat/status?kode=ZZZZZZZZZZ')->assertOk()->assertSee('data-status-kosong', false);
});

it('processes, numbers and renders the letter, then lets the resident download it', function () {
    Notification::fake();
    kepalaDesa();
    $p = pemohon();
    $s = Surat::query()->create(['jenis_id' => jenis('SKD')->id, 'penduduk_id' => $p->id, 'isian' => ['keperluan' => '<b>Melamar</b> kerja'], 'email' => 'siti@x.test']);

    $this->actingAs(desaUser('pelayanan'));
    Livewire::test(SuratProses::class)->call('open', ['id' => $s->id])->call('proses')->assertDispatched('dk-toast');
    expect($s->fresh()->status)->toBe('diproses');
    Livewire::test(SuratProses::class)->call('open', ['id' => $s->id])->call('selesaikan');

    $s->refresh();
    $tahun = now()->format('Y');
    expect($s->status)->toBe('selesai')->and($s->nomor)->toMatch('#^SKD/001/[IVX]+/'.$tahun.'$#')
        ->and($s->penandatangan['nama'])->toBe('H. Sukarman')->and($s->berkas)->not->toBeNull();
    Storage::disk('local')->assertExists($s->berkas);
    expect(Storage::disk('local')->get($s->berkas))->toStartWith('%PDF');
    Notification::assertSentOnDemand(SuratWarga::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'siti@x.test');

    // The filled template escapes resident input.
    expect((string) app(Templat::class)->isi($s))->toContain('Siti Aminah')->not->toContain('{wilayah_desa}')->not->toContain(', ,')->toContain('&lt;b&gt;Melamar&lt;/b&gt; kerja')->not->toContain('{nama}');

    auth()->logout();
    $this->get('/layanan/surat/status?kode='.$s->kode)->assertSee('data-form-unduh', false);
    $this->post('/layanan/surat/unduh', ['kode' => $s->kode, 'tanggal_lahir' => '1991-01-01'])->assertSessionHasErrors('tanggal_lahir', null, 'unduh');
    $this->post('/layanan/surat/unduh', ['kode' => strtolower($s->kode), 'tanggal_lahir' => '1990-01-01'])->assertOk()->assertDownload();

    // QR target: genuine letters show a masked name; anything else is reported as not found.
    $this->get('/surat/cek/'.$s->kode_verifikasi)->assertOk()->assertSee('data-surat-asli', false)->assertSee('Siti A*****')->assertSee($s->nomor)->assertDontSee('Aminah');
    $this->get('/surat/cek/'.str_repeat('a', 32))->assertOk()->assertSee('data-surat-palsu', false);
});

it('sends approval letters to the village head and lets staff refuse requests', function () {
    Notification::fake();
    kepalaDesa();
    $kepala = desaUser('kepala-desa');
    $p = pemohon();
    $s = Surat::query()->create(['jenis_id' => jenis('SKTM')->id, 'penduduk_id' => $p->id, 'isian' => ['keperluan' => 'Beasiswa']]);

    $this->actingAs(desaUser('pelayanan'));
    Livewire::test(SuratProses::class)->call('open', ['id' => $s->id])->call('selesaikan');
    expect($s->fresh()->status)->toBe('menunggu_ttd')->and($s->fresh()->nomor)->toBeNull();
    Notification::assertSentTo($kepala, SuratMenungguTtd::class);
    Livewire::test(SuratProses::class)->call('open', ['id' => $s->id])->call('setujui')->assertForbidden();

    $this->actingAs($kepala);
    Livewire::test(SuratProses::class)->call('open', ['id' => $s->id])->call('setujui');
    expect($s->fresh()->status)->toBe('selesai')->and($s->fresh()->nomor)->toStartWith('SKTM/001/');

    $t = Surat::query()->create(['jenis_id' => jenis('SKD')->id, 'penduduk_id' => $p->id, 'isian' => ['keperluan' => 'x'], 'email' => 'siti@x.test']);
    $this->actingAs(desaUser('pelayanan'));
    Livewire::test(SuratProses::class)->call('open', ['id' => $t->id])->call('tolak')->assertHasErrors('alasan')
        ->set('alasan', 'Data alamat belum diperbarui.')->call('tolak');
    expect($t->fresh()->status)->toBe('ditolak');
    $this->get('/layanan/surat/status?kode='.$t->kode)->assertSee('Data alamat belum diperbarui.');
    Notification::assertSentOnDemand(SuratWarga::class);
});

it('numbers per type or globally and refuses to finish without a village head', function () {
    $p = pemohon();
    $this->actingAs(desaUser('pelayanan'));
    $baru = fn (string $kode) => Livewire::test(SuratBaru::class)->set('pendudukId', $p->id)->set('jenisId', jenis($kode)->id)
        ->set('isian', ['keperluan' => 'Uji', 'keterangan' => 'Uji'])->call('simpan');

    $baru('SKD')->assertDispatched('dk-toast', type: 'danger');
    expect(Surat::query()->count())->toBe(0);

    kepalaDesa();
    $baru('SKD')->assertDispatched('dk-toast', type: 'success');
    $baru('SKD');
    $baru('SKET');
    expect(Surat::query()->orderBy('id')->pluck('nomor')->map(fn ($n) => explode('/', $n)[0].'/'.explode('/', $n)[1])->all())
        ->toBe(['SKD/001', 'SKD/002', 'SKET/001'])
        ->and(Surat::query()->pluck('sumber')->unique()->all())->toBe(['kantor']);

    settings()->set('desa.layanan.urut', 'global');
    settings()->set('desa.layanan.format_nomor', '470/{urut}/{tahun}');
    $baru('SKD');
    expect(Surat::query()->latest('id')->value('nomor'))->toBe('470/003/'.now()->format('Y'));

    // Residents with letters cannot be deleted.
    expect($p->deletionBlocker())->not->toBeNull();
});

it('closes online requests when the village turns them off', function () {
    settings()->set('desa.layanan.online', false);
    $this->get('/layanan')->assertOk()->assertSee('data-layanan-tutup', false);
    $this->get('/layanan/surat')->assertRedirect('/layanan');
    $this->post('/layanan/surat/verifikasi', ['nik' => '3201010101900001', 'tanggal_lahir' => '1990-01-01', 'jenis' => 'x'])->assertNotFound();
});
