<?php

use App\Desa\Penduduk\Livewire\NikPenduduk;
use App\Desa\Penduduk\Livewire\PendudukForm;
use App\Desa\Penduduk\Livewire\PendudukTable;
use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Profil\Models\Wilayah;
use App\Desa\Statistik\Statistik;
use Digitalku\Core\Audit\AuditEntry as Activity;
use Digitalku\Modules\ImportExport\Import\ImporterRegistry;
use Digitalku\Modules\ImportExport\ImportManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

/** Dusun Krajan › RW 01 › RT 02 and Dusun Sukasari › RW 03 › RT 01; returns the RT ids. */
function wilayahContoh(): array
{
    $out = [];
    foreach ([['Krajan', '01', '02'], ['Sukasari', '03', '01']] as $i => [$dusun, $rw, $rt]) {
        $d = Wilayah::query()->create(['tingkat' => 'dusun', 'nama' => $dusun, 'urutan' => $i]);
        $w = Wilayah::query()->create(['tingkat' => 'rw', 'nama' => $rw, 'parent_id' => $d->id]);
        $out[$dusun] = Wilayah::query()->create(['tingkat' => 'rt', 'nama' => $rt, 'parent_id' => $w->id])->id;
    }

    return $out;
}

function warga(string $nik, array $attributes = []): Penduduk
{
    return Penduduk::query()->create($attributes + [
        'nik' => $nik, 'no_kk' => '3201010101900100', 'nama' => 'Warga '.substr($nik, -4), 'jenis_kelamin' => 'L',
        'tanggal_lahir' => '1990-01-01', 'agama' => 'islam', 'pendidikan' => 'sma', 'pekerjaan' => 'petani', 'status_perkawinan' => 'kawin',
    ]);
}

it('keeps NIK and KK encrypted, unique through a hash, and masked', function () {
    $p = warga('3201010101900001');
    $raw = DB::table('desa_penduduk')->where('id', $p->id)->first();
    expect($raw->nik)->not->toContain('3201010101900001')->and($raw->no_kk)->not->toContain('3201010101900100')
        ->and($raw->nik_hash)->toBe(Penduduk::hash('3201010101900001'))
        ->and($p->nikSamar())->toBe('3201********0001')
        ->and($p->toArray())->not->toHaveKeys(['nik', 'no_kk', 'nik_hash'])
        ->and(Penduduk::query()->nik('3201 0101 0190 0001')->sole()->id)->toBe($p->id);

    // The audit log never stores the numbers.
    expect(Activity::query()->where('subject_type', Penduduk::class)->get()->pluck('properties')->toJson())->not->toContain('3201010101900001');

    $this->actingAs(desaUser('pelayanan'));
    Livewire::test(PendudukForm::class)->set('data.nik', '3201010101900001')->set('data.nama', 'Ganda')->set('data.jenis_kelamin', 'P')
        ->set('data.tanggal_lahir', '1995-05-05')->call('submit')->assertHasErrors('data.nik');
    Livewire::test(PendudukForm::class)->call('open', ['id' => $p->id])->assertSet('data.nik', '3201010101900001')->assertSet('data.nik_hash', null)
        ->set('data.nama', 'Budi Santoso')->call('submit')->assertHasNoErrors();
    expect($p->fresh()->nama)->toBe('Budi Santoso');
});

it('limits resident data to the right roles and audits exports and reveals', function () {
    $p = warga('3201010101900001', ['nama' => 'Siti Aminah']);
    foreach (['operator', 'penulis'] as $role) {
        $this->actingAs(desaUser($role));
        $this->get('/admin/desa/penduduk')->assertForbidden();
        $this->get('/admin/desa/penduduk/'.$p->id)->assertForbidden();
    }

    $this->actingAs(desaUser('pelayanan'));
    $this->get('/admin/desa/penduduk')->assertOk()->assertSee('data-desa-create', false)->assertSee(helpMark('penduduk.help.table'), false)
        ->assertSee('data-penduduk-impor', false);
    Livewire::test(PendudukTable::class)->assertSee('3201********0001')->assertDontSee('3201010101900001')
        ->set('search', '3201010101900001')->assertSee('Siti Aminah')
        ->set('search', '3201010101900002')->assertDontSee('Siti Aminah')
        ->call('runExport', 'csv')->assertForbidden();
    $this->get('/admin/desa/penduduk/'.$p->id)->assertOk()->assertSee('data-penduduk-detail', false)->assertSee('3201********0001')->assertDontSee('3201010101900001');
    Livewire::test(NikPenduduk::class, ['pendudukId' => $p->id])->assertDontSee('3201010101900001')->call('tampilkan')->assertSee('3201010101900001');
    expect(Activity::query()->where('event', 'desa.penduduk.lihat_nik')->count())->toBe(1);

    $this->actingAs(desaUser('sekretaris'));
    Livewire::test(PendudukTable::class)->call('runExport', 'csv');
    expect(Activity::query()->where('event', 'desa.penduduk.export')->count())->toBe(1);
});

it('filters residents by hamlet, sex and age', function () {
    $rt = wilayahContoh();
    warga('3201010101900001', ['nama' => 'Ani Krajan', 'jenis_kelamin' => 'P', 'wilayah_id' => $rt['Krajan']]);
    warga('3201010101900002', ['nama' => 'Bayu Sukasari', 'wilayah_id' => $rt['Sukasari'], 'tanggal_lahir' => now()->subYears(2)->toDateString()]);
    $krajan = Wilayah::query()->where('nama', 'Krajan')->sole()->id;

    $this->actingAs(desaUser('pelayanan'));
    Livewire::test(PendudukTable::class)->set('filters.dusun', (string) $krajan)->assertSee('Ani Krajan')->assertDontSee('Bayu Sukasari');
    Livewire::test(PendudukTable::class)->set('filters.umur', 'balita')->assertSee('Bayu Sukasari')->assertDontSee('Ani Krajan');
    Livewire::test(PendudukTable::class)->set('filters.jenis_kelamin', 'P')->assertSee('Ani Krajan')->assertDontSee('Bayu Sukasari');

    // An area with residents cannot be deleted.
    expect(Wilayah::query()->find($rt['Krajan'])->deletionBlocker())->not->toBeNull();
});

it('imports residents with loose spellings and matching areas', function () {
    wilayahContoh();
    $user = desaUser('pelayanan');
    $this->actingAs($user);
    $importer = app(ImporterRegistry::class)->get('desa.penduduk');
    $manager = app(ImportManager::class);
    $csv = fn (string $isi) => UploadedFile::fake()->createWithContent('penduduk.csv', $isi);

    $record = $manager->store($csv("NIK,No KK,Nama,JK,Tempat Lahir,Tanggal Lahir,Dusun,RW,RT,Agama,Pendidikan,Pekerjaan,Status Kawin\n"
        ."3201010101900001,3201010101900100,Siti Aminah,Perempuan,Bogor,1990-01-01,Dusun Krajan,1,2,Islam,SLTA/Sederajat,Petani/Pekebun,Kawin\n"
        ."3201010101900002,,Budi,Laki-laki,,1985-02-03,Krajan,01,09,Islam,,,\n"
        ."320101,,NIK Pendek,L,,1985-02-03,,,,,,,\n"
        ."3201010101900003,,Agama Aneh,L,,1985-02-03,,,,Jedi,,,\n"), $importer, $user->id);
    $manager->start($record, 'create');

    $siti = Penduduk::query()->nik('3201010101900001')->sole();
    expect($siti->jenis_kelamin)->toBe('P')->and($siti->pendidikan)->toBe('sma')->and($siti->pekerjaan)->toBe('petani')
        ->and($siti->wilayah?->nama)->toBe('02')->and($siti->status)->toBe('hidup')
        ->and(Penduduk::query()->count())->toBe(1)->and($record->fresh()->failed)->toBe(3);

    $record = $manager->store($csv("NIK,Nama,JK,Tanggal Lahir,Status\n3201010101900001,Siti Aminah,P,1990-01-01,Pindah\n"), $importer, $user->id);
    $manager->start($record, 'upsert');
    expect($siti->fresh()->status)->toBe('pindah');
});

it('publishes aggregate statistics of living residents only', function () {
    $rt = wilayahContoh();
    warga('3201010101900001', ['jenis_kelamin' => 'P', 'wilayah_id' => $rt['Krajan'], 'nama' => 'Rahasia Satu']);
    warga('3201010101900002', ['wilayah_id' => $rt['Krajan'], 'no_kk' => '3201010101900200', 'tanggal_lahir' => now()->subYears(3)->toDateString()]);
    warga('3201010101900003', ['wilayah_id' => $rt['Sukasari'], 'pendidikan' => null]);
    warga('3201010101900004', ['status' => 'meninggal']);

    $s = app(Statistik::class);
    expect($s->ringkasan())->toBe(['penduduk' => 3, 'laki' => 2, 'perempuan' => 1, 'kk' => 2])
        ->and(collect($s->kategori('dusun'))->pluck('jumlah', 'label')->all())->toBe(['Krajan' => 2, 'Sukasari' => 1])
        ->and(collect($s->kategori('umur'))->firstWhere('kode', '0_4')['jumlah'])->toBe(1)
        ->and(collect($s->kategori('pendidikan'))->pluck('jumlah', 'kode')->all())->toBe(['sma' => 2, 'tidak_diisi' => 1]);

    settings()->set('desa.statistik.tampil_agama', false);
    $this->get('/statistik')->assertOk()->assertSee('data-statistik-ringkasan', false)->assertSee('data-statistik="dusun"', false)
        ->assertDontSee('data-statistik="agama"', false)->assertDontSee('Rahasia Satu')->assertDontSee('3201');
});
