<?php

use App\Desa\Laporan\Laporan;
use App\Desa\Laporan\Livewire\LaporanDesa;
use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Models\Surat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
    Carbon::setTestNow(Carbon::parse('2026-12-15 10:00', 'Asia/Jakarta'));
    settings()->set('general.regional.timezone', 'Asia/Jakarta');
});

afterEach(fn () => Carbon::setTestNow());

/** Two SKD letters (one finished after 2 days, one refused), one SKTM in progress, one old letter; three complaints. */
function dataLaporan(): void
{
    $p = Penduduk::query()->create(['nik' => '3201010101900001', 'nama' => 'Siti Aminah', 'jenis_kelamin' => 'P', 'tanggal_lahir' => '1990-01-01']);
    $skd = JenisSurat::query()->where('kode', 'SKD')->sole()->id;
    $sktm = JenisSurat::query()->where('kode', 'SKTM')->sole()->id;
    $buat = function (array $a) use ($p) {
        $s = Surat::query()->create($a + ['penduduk_id' => $p->id]);
        $s->forceFill(['created_at' => $a['created_at']])->saveQuietly();
    };
    $buat(['jenis_id' => $skd, 'sumber' => 'online', 'status' => 'selesai', 'nomor' => 'SKD/001/XII/2026', 'tanggal_surat' => '2026-12-05',
        'selesai_at' => Carbon::parse('2026-12-05 03:00'), 'created_at' => Carbon::parse('2026-12-03 03:00'), 'penandatangan' => ['nama' => 'H. Sukarman', 'jabatan' => 'Kepala Desa', 'nip' => null]]);
    $buat(['jenis_id' => $skd, 'sumber' => 'kantor', 'status' => 'ditolak', 'created_at' => Carbon::parse('2026-12-10 03:00')]);
    $buat(['jenis_id' => $sktm, 'sumber' => 'online', 'status' => 'diproses', 'created_at' => Carbon::parse('2026-12-14 03:00')]);
    $buat(['jenis_id' => $skd, 'sumber' => 'online', 'status' => 'selesai', 'nomor' => 'SKD/009/X/2026', 'tanggal_surat' => '2026-10-01',
        'selesai_at' => Carbon::parse('2026-10-01 03:00'), 'created_at' => Carbon::parse('2026-10-01 01:00')]);

    foreach ([['infrastruktur', 'selesai', '2026-12-04 03:00', '2026-12-05 03:00'], ['infrastruktur', 'baru', '2026-12-12 03:00', null], ['sosial', 'diproses', '2026-12-13 03:00', '2026-12-16 03:00']] as [$k, $st, $masuk, $tanggap]) {
        $a = Pengaduan::query()->create(['nama' => 'Budi', 'kategori' => $k, 'judul' => 'Judul aduan', 'isi' => 'Isi aduan panjang.', 'status' => $st, 'ditanggapi_at' => $tanggap]);
        $a->forceFill(['created_at' => Carbon::parse($masuk)])->saveQuietly();
    }
}

it('opens the reports for the village head and service staff only', function () {
    $this->actingAs(desaUser('kepala-desa'));
    $this->get('/admin/desa/laporan')->assertOk()->assertSee('data-laporan="ringkasan"', false)->assertSee('data-laporan-ekspor', false)
        ->assertSee('data-tab="surat_keluar"', false)->assertSee('data-tab="pengaduan"', false);

    $this->actingAs(desaUser('pelayanan'));
    $this->get('/admin/desa/laporan')->assertOk()->assertDontSee('data-laporan-ekspor', false);
    Livewire::test(LaporanDesa::class)->call('ekspor')->assertForbidden();

    foreach (['operator', 'penulis'] as $role) {
        $this->actingAs(desaUser($role));
        $this->get('/admin/desa/laporan')->assertForbidden();
    }
});

it('counts letters and complaints for the period', function () {
    dataLaporan();
    $l = app(Laporan::class);

    expect($l->ringkasan('2026-12-01', '2026-12-15'))->toMatchArray([
        'surat_masuk' => 3, 'surat_selesai' => 1, 'surat_rata_hari' => 2.0, 'pengaduan_masuk' => 3, 'pengaduan_rata_hari' => 2.0,
    ]);
    expect($l->perJenis('2026-12-01', '2026-12-15'))->toBe([
        ['nama' => 'Surat Keterangan Domisili', 'masuk' => 2, 'online' => 1, 'kantor' => 1, 'selesai' => 1, 'ditolak' => 1, 'rata_hari' => 2.0],
        ['nama' => 'Surat Keterangan Tidak Mampu', 'masuk' => 1, 'online' => 1, 'kantor' => 0, 'selesai' => 0, 'ditolak' => 0, 'rata_hari' => null],
    ]);
    expect(collect($l->suratKeluar('2026-12-01', '2026-12-31'))->pluck('nomor')->all())->toBe(['SKD/001/XII/2026'])
        ->and(collect($l->pengaduan('2026-12-01', '2026-12-15'))->firstWhere('kategori', 'Infrastructure'))->toMatchArray(['masuk' => 2, 'terbuka' => 1, 'selesai' => 1, 'rata_hari' => 1.0]);

    $harian = $l->harian('2026-12-01', '2026-12-15');
    expect($harian)->toHaveCount(15)->and(collect($harian)->firstWhere('tanggal', '2026-12-03')['surat'])->toBe(1);
});

it('exports the open tab to Excel', function () {
    dataLaporan();
    $this->actingAs(desaUser('kepala-desa'));
    Livewire::test(LaporanDesa::class)->set('dari', '2026-12-01')->set('sampai', '2026-12-31')->call('pilihTab', 'surat_keluar')
        ->assertSee('SKD/001/XII/2026')->assertDontSee('SKD/009/X/2026')
        ->call('ekspor')->assertFileDownloaded('laporan-desa-surat-keluar-2026-12-01-2026-12-31.xlsx');
});

it('shows the village widgets on the dashboard by role', function () {
    dataLaporan();
    $this->actingAs(desaUser('pelayanan'));
    $this->get('/admin')->assertOk()->assertSee('data-desa-widget="layanan"', false)->assertSee('data-stat="pengaduan_baru"', false)->assertDontSee('data-desa-widget="konten"', false);
    $this->actingAs(desaUser('penulis'));
    $this->get('/admin')->assertOk()->assertSee('data-desa-widget="konten"', false)->assertDontSee('data-desa-widget="layanan"', false);
});
