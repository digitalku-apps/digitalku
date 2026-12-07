<?php

use App\Desa\Transparansi\Livewire\ApbdesForm;
use App\Desa\Transparansi\Livewire\BarisForm;
use App\Desa\Transparansi\Livewire\DokumenForm;
use App\Desa\Transparansi\Models\Apbdes;
use App\Desa\Transparansi\Models\ApbdesBaris;
use App\Desa\Transparansi\Models\Dokumen;
use Digitalku\Modules\ImportExport\Import\ImporterRegistry;
use Digitalku\Modules\ImportExport\ImportManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

function apbdesContoh(int $tahun = 2026, bool $terbit = true): Apbdes
{
    $a = Apbdes::query()->create(['tahun' => $tahun, 'status' => 'ditetapkan', 'nomor_perdes' => '3/2025', 'terbit' => $terbit]);
    foreach ([
        ['pendapatan', '4.2.1', 'Pendapatan Transfer', 'Dana Desa', 900_000_000, 900_000_000],
        ['pendapatan', '4.1.1', 'Pendapatan Asli Desa', 'Hasil usaha BUMDes', 100_000_000, 40_000_000],
        ['belanja', '2.1.1', 'Bidang Pembangunan Desa', 'Pengaspalan jalan dusun', 600_000_000, 450_000_000],
        ['belanja', '1.1.1', 'Bidang Penyelenggaraan Pemerintahan', 'Penghasilan tetap perangkat', 450_000_000, 300_000_000],
        ['pembiayaan_penerimaan', '6.1.1', 'Penerimaan Pembiayaan', 'SILPA tahun sebelumnya', 80_000_000, 80_000_000],
        ['pembiayaan_pengeluaran', '6.2.1', 'Pengeluaran Pembiayaan', 'Penyertaan modal BUMDes', 20_000_000, 20_000_000],
    ] as [$jenis, $kode, $kelompok, $uraian, $anggaran, $realisasi]) {
        $a->baris()->create(compact('jenis', 'kode', 'kelompok', 'uraian', 'anggaran', 'realisasi'));
    }

    return $a;
}

it('shows the transparency admin pages to the right roles', function () {
    $this->actingAs(desaUser('sekretaris'));
    foreach (['apbdes', 'apbdes-baris', 'dokumen'] as $page) {
        $this->get('/admin/desa/'.$page)->assertOk()->assertSee('data-desa-create', false)->assertSee(helpMark($page.'.help.table'), false);
    }
    $this->get('/admin/desa/apbdes-baris')->assertSee('data-apbdes-impor', false);
    $this->get('/admin/import-export/import/desa.apbdes')->assertOk();

    // Operators manage documents but not the budget; the village head only reads.
    $this->actingAs(desaUser('operator'));
    $this->get('/admin/desa/dokumen')->assertOk()->assertSee('data-desa-create', false);
    $this->get('/admin/desa/apbdes')->assertForbidden();
    $this->actingAs(desaUser('kepala-desa'));
    $this->get('/admin/desa/apbdes')->assertOk()->assertDontSee('data-desa-create', false);
    $this->get('/admin/import-export/import/desa.apbdes')->assertForbidden();
    $this->actingAs(desaUser('penulis'));
    $this->get('/admin/desa/dokumen')->assertForbidden();
});

it('sums the budget into income, spending, surplus and financing', function () {
    $r = apbdesContoh()->ringkasan();
    expect($r['pendapatan'])->toBe(['anggaran' => 1_000_000_000.0, 'realisasi' => 940_000_000.0])
        ->and($r['belanja']['anggaran'])->toBe(1_050_000_000.0)
        ->and($r['surplus'])->toBe(-50_000_000.0)
        ->and($r['pembiayaan_netto'])->toBe(60_000_000.0)
        ->and($r['silpa'])->toBe(10_000_000.0)
        ->and($r['persen_pendapatan'])->toBe(94.0)
        ->and($r['persen_belanja'])->toBe(71.4);
});

it('keeps one budget per year and lets secretaries add lines', function () {
    $this->actingAs(desaUser('sekretaris'));
    Livewire::test(ApbdesForm::class)->set('data.tahun', 2026)->set('data.status', 'rancangan')->call('submit')->assertHasNoErrors();
    Livewire::test(ApbdesForm::class)->set('data.tahun', 2026)->call('submit')->assertHasErrors('data.tahun');
    $a = Apbdes::query()->sole();
    Livewire::test(BarisForm::class)->set('data.apbdes_id', $a->id)->set('data.jenis', 'belanja')->set('data.kelompok', 'Bidang Pembangunan Desa')
        ->set('data.uraian', 'Sumur bor')->set('data.anggaran', 75000000)->set('data.realisasi', null)->call('submit')->assertHasNoErrors();
    expect($a->baris()->sole()->realisasi)->toBe('0.00');

    $a->delete();
    expect(ApbdesBaris::query()->count())->toBe(0);
});

it('imports budget lines from a spreadsheet and updates them by code', function () {
    $user = desaUser('sekretaris');
    $this->actingAs($user);
    $importer = app(ImporterRegistry::class)->get('desa.apbdes');
    expect($importer)->not->toBeNull()->and(app(ImporterRegistry::class)->allows($importer))->toBeTrue();

    $csv = fn (string $isi) => UploadedFile::fake()->createWithContent('apbdes.csv', $isi);
    $manager = app(ImportManager::class);
    $record = $manager->store($csv("Tahun,Jenis,Kode,Kelompok,Uraian,Anggaran,Realisasi\n"
        ."2027,Pendapatan,4.2.1,Pendapatan Transfer,Dana Desa,900000000,0\n"
        ."2027,Pembiayaan - Penerimaan,6.1.1,Penerimaan Pembiayaan,SILPA,50000000,0\n"
        ."2027,Bantuan,9.9,Lain,Salah jenis,1000,0\n"), $importer, $user->id);
    $manager->start($record, 'create');

    $a = Apbdes::query()->where('tahun', 2027)->sole();
    expect($a->status)->toBe('rancangan')->and($a->terbit)->toBeFalse()
        ->and($a->baris()->pluck('jenis')->all())->toEqualCanonicalizing(['pendapatan', 'pembiayaan_penerimaan'])
        ->and($record->fresh()->failed)->toBe(1);

    $record = $manager->store($csv("Tahun,Jenis,Kode,Kelompok,Uraian,Anggaran,Realisasi\n2027,Pendapatan,4.2.1,Pendapatan Transfer,Dana Desa,950000000,475000000\n"), $importer, $user->id);
    $manager->start($record, 'upsert');
    expect($a->baris()->where('kode', '4.2.1')->sole()->realisasi)->toBe('475000000.00')->and($a->baris()->count())->toBe(2);
});

it('publishes the budget with totals, per-field bars and details', function () {
    apbdesContoh(2026);
    apbdesContoh(2025);
    apbdesContoh(2027, terbit: false);

    $this->get('/transparansi')->assertOk()->assertSee('data-apbdes-ringkasan', false)->assertSee('APBDes 2026')
        ->assertSee('Rp 1.000.000.000')->assertSee('94,0%')->assertSee(__('desa::desa.situs.defisit'))
        ->assertSee('data-apbdes-grafik', false)->assertSee('Bidang Pembangunan Desa')
        ->assertSee('Pengaspalan jalan dusun')->assertDontSee('?tahun=2027', false);
    $this->get('/transparansi?tahun=2025')->assertOk()->assertSee('APBDes 2025');
    $this->get('/transparansi?tahun=2027')->assertOk()->assertSee('APBDes 2026');

    Apbdes::query()->delete();
    $this->get('/transparansi')->assertOk()->assertSee('data-apbdes-kosong', false);
});

it('stores documents privately and counts downloads once per visitor', function () {
    Storage::fake('local');
    $this->actingAs(desaUser('operator'));
    Livewire::test(DokumenForm::class)->set('data.judul', 'Perdes APBDes 2026')->set('data.kategori', 'perdes')->set('data.nomor', '3/2025')
        ->set('uploads.berkas', UploadedFile::fake()->createWithContent('perdes.pdf', '%PDF-1.4 contoh'))->call('submit')->assertHasNoErrors();
    $d = Dokumen::query()->sole();
    expect($d->slug)->toBe('perdes-apbdes-2026')->and($d->ukuran)->toBeGreaterThan(0);
    Storage::disk('local')->assertExists($d->berkas);
    Dokumen::query()->create(['judul' => 'SK Tersembunyi', 'slug' => 'sk-tersembunyi', 'kategori' => 'sk', 'berkas' => 'desa/dokumen/x.pdf', 'aktif' => false]);

    auth()->logout();
    $this->get('/transparansi/dokumen')->assertOk()->assertSee('Perdes APBDes 2026')->assertDontSee('SK Tersembunyi')->assertSee('data-dokumen-filter', false);
    $this->get('/transparansi/dokumen?kategori=sk')->assertOk()->assertDontSee('Perdes APBDes 2026');
    $this->get('/transparansi/dokumen/perdes-apbdes-2026/unduh')->assertOk()->assertDownload('perdes-apbdes-2026.pdf');
    $this->get('/transparansi/dokumen/perdes-apbdes-2026/unduh')->assertOk();
    expect($d->fresh()->unduhan)->toBe(1);
    $this->get('/transparansi/dokumen/sk-tersembunyi/unduh')->assertNotFound();

    $berkas = $d->berkas;
    $d->delete();
    Storage::disk('local')->assertMissing($berkas);
});
