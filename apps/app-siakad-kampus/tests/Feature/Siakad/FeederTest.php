<?php

use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Dosen;
use Digitalku\Modules\Feeder\Livewire\FeederPage;
use Digitalku\Modules\Feeder\Models\Log;
use Digitalku\Modules\Feeder\Models\MapRecord;
use Digitalku\Modules\Feeder\Models\Reference;
use Digitalku\Modules\Feeder\Models\Run;
use Digitalku\Modules\Feeder\Sync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Simulated Neo Feeder answering the acts the Siakad mappings use (not a real server). */
function siakadFakeFeeder(): void
{
    settings()->set('feeder.connection.url', 'http://feeder.test:3003');
    settings()->set('feeder.connection.username', 'pt-user');
    settings()->set('feeder.connection.password', 'Rahasia-123');
    Http::fake(['feeder.test:3003/*' => function (Request $r) {
        $ok = fn (array $data) => Http::response(['error_code' => 0, 'error_desc' => '', 'data' => $data]);

        return match ($r['act']) {
            'GetToken' => $ok(['token' => 'tok']),
            'GetProfilPT' => $ok([['id_perguruan_tinggi' => 'pt-1']]),
            'GetProdi' => str_contains((string) $r['filter'], '55201') ? $ok([['id_prodi' => 'prodi-1']]) : $ok([]),
            'GetListDosen' => str_contains((string) $r['filter'], '0401') ? $ok([['id_dosen' => 'dosen-1']]) : $ok([]),
            'GetListPenugasanDosen' => $ok([['id_registrasi_dosen' => 'reg-dosen-1']]),
            'InsertMataKuliah' => $ok(['id_matkul' => 'mk-'.$r['record']['kode_mata_kuliah']]),
            'InsertBiodataMahasiswa' => $ok(['id_mahasiswa' => 'mhs-'.$r['record']['nik']]),
            'InsertRiwayatPendidikanMahasiswa' => $ok(['id_registrasi_mahasiswa' => 'regm-'.$r['record']['nim']]),
            'InsertKelasKuliah' => $ok(['id_kelas_kuliah' => 'kls-1']),
            'InsertDosenPengajarKelasKuliah' => $ok(['id_aktivitas_mengajar' => 'ajar-1']),
            'GetBiodataMahasiswa' => $ok([['nama_mahasiswa' => 'Mhs 2025000001', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Bogor', 'tanggal_lahir' => '02-01-2006',
                'id_agama' => '1', 'nik' => '3201010101060001', 'nama_ibu_kandung' => 'Siti', 'kelurahan' => 'Dago', 'id_wilayah' => '026001 ']]),
            'GetListPerkuliahanMahasiswa' => $ok([['id_status_mahasiswa' => 'A', 'ips' => '4.00', 'ipk' => '4.00', 'sks_semester' => '3', 'total_sks' => '3', 'biaya_kuliah_smt' => '5000000.00']]),
            'InsertPesertaKelasKuliah', 'UpdateNilaiPerkuliahanKelas', 'UpdateMataKuliah', 'UpdateBiodataMahasiswa', 'DeletePesertaKelasKuliah', 'DeleteKelasKuliah',
            'DeleteDosenPengajarKelasKuliah', 'InsertPerkuliahanMahasiswa', 'UpdatePerkuliahanMahasiswa', 'InsertMahasiswaLulusDO', 'UpdateMahasiswaLulusDO' => $ok([]),
            default => Http::response(['error_code' => 999, 'error_desc' => 'Unknown act '.$r['act'], 'data' => []]),
        };
    }]);
}

/** @return array<string, mixed> */
function feederDunia(): array
{
    $prodi = prodi('55201');
    prodi('99999'); // not registered in PDDikti
    $semester = krsSemester();
    $dosen = Dosen::create(['nama' => 'Pengampu', 'nidn' => '0401', 'prodi_id' => $prodi->id, 'status' => 'aktif']);
    $mk = mk($prodi, 'IF101', 3);
    $kelas = kelas($mk, $semester);
    $kelas->dosen()->attach($dosen->id, ['rencana_pertemuan' => 16]);
    $kelas->forceFill(['nilai_dikunci_at' => now()])->save();
    $bio = ['jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2006-01-02', 'agama' => 'islam', 'nama_ibu' => 'Siti', 'kelurahan' => 'Dago', 'id_wilayah' => '026001'];
    $ani = mahasiswa('2025000001', $prodi->id, $bio + ['nik' => '3201010101060001']);
    $budi = mahasiswa('2025000002', $prodi->id, ['nik' => '123']); // incomplete biodata
    foreach ([$ani, $budi] as $m) {
        $krs = Krs::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'semester_id' => $semester->id, 'prodi_id' => $prodi->id, 'status' => Krs::DISETUJUI, 'batas_sks' => 24]);
        $krs->detail()->create(['kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'sks' => 3, 'nilai_angka' => 85, 'nilai_huruf' => 'A', 'bobot' => 4]);
    }

    return compact('prodi', 'semester', 'dosen', 'mk', 'kelas', 'ani', 'budi');
}

it('registers the Siakad entities in dependency order', function () {
    expect(array_keys(app(Sync::class)->entities()))
        ->toBe(['prodi', 'matakuliah', 'dosen', 'mahasiswa', 'kelas', 'dosen_pengajar', 'peserta_kelas', 'nilai', 'aktivitas_kuliah', 'lulus_keluar']);
});

it('maps Siakad data to Feeder payloads in order, logging row errors without stopping the run', function () {
    $w = feederDunia();
    siakadFakeFeeder();
    $run = app(Sync::class)->start(array_keys(app(Sync::class)->entities()), false, null)->refresh();

    expect($run->status)->toBe(Run::SELESAI);
    $log = fn (string $entity) => Log::query()->where('entity', $entity)->pluck('status', 'local_id')->all();
    expect($log('prodi'))->toEqual([(string) $w['prodi']->id => 'ok', (string) ($w['prodi']->id + 1) => 'error'])
        ->and(Log::query()->where('entity', 'prodi')->where('status', 'error')->value('message'))->toContain('99999')
        ->and($w['prodi']->fresh()->feeder_id)->toBe('prodi-1');
    expect($log('mahasiswa'))->toEqual([(string) $w['ani']->id => 'ok', (string) $w['budi']->id => 'error'])
        ->and(Log::query()->where('local_id', $w['budi']->id)->where('entity', 'mahasiswa')->value('message'))->toContain('NIK')->toContain(__('siakad::siakad.dosen.jenis_kelamin'))->toContain(__('siakad::siakad.mahasiswa.kelurahan'))->not->toContain('siakad::')
        ->and($w['ani']->fresh()->feeder_id)->toBe('regm-2025000001');
    // Budi's participant / grade rows fail because his registration id is missing; Ani's go through.
    expect(Log::query()->where('entity', 'peserta_kelas')->where('status', 'error')->value('message'))
        ->toBe(__('feeder::feeder.err.dependency', ['entity' => __('siakad::siakad.feeder.entities.mahasiswa'), 'id' => '2025000002 Mhs 2025000002']));
    expect(array_count_values($log('peserta_kelas')))->toEqual(['ok' => 1, 'error' => 1])
        ->and(array_count_values($log('nilai')))->toEqual(['ok' => 1, 'error' => 1])
        ->and($log('kelas'))->toEqual([(string) $w['kelas']->id => 'ok'])
        ->and(array_values($log('dosen_pengajar')))->toBe(['ok']);

    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertMataKuliah' && $r['record']['id_prodi'] === 'prodi-1' && $r['record']['sks_mata_kuliah'] === 3 && $r['record']['nama_mata_kuliah'] === 'MK IF101' && $r['record']['id_jenis_mata_kuliah'] === 'A');
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertBiodataMahasiswa' && $r['record']['id_agama'] === 1 && $r['record']['jenis_kelamin'] === 'L' && $r['record']['id_wilayah'] === '026001' && $r['record']['kelurahan'] === 'Dago');
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertRiwayatPendidikanMahasiswa' && $r['record']['id_mahasiswa'] === 'mhs-3201010101060001'
        && $r['record']['id_perguruan_tinggi'] === 'pt-1' && $r['record']['id_prodi'] === 'prodi-1' && $r['record']['id_jenis_daftar'] === '1');
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertKelasKuliah' && $r['record']['id_matkul'] === 'mk-IF101' && $r['record']['id_semester'] === $w['semester']->kode && $r['record']['nama_kelas_kuliah'] === 'A');
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertDosenPengajarKelasKuliah' && $r['record']['id_registrasi_dosen'] === 'reg-dosen-1' && $r['record']['id_kelas_kuliah'] === 'kls-1' && $r['record']['rencana_minggu_pertemuan'] === 16);
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertPesertaKelasKuliah' && $r['record'] === ['id_kelas_kuliah' => 'kls-1', 'id_registrasi_mahasiswa' => 'regm-2025000001']);
    Http::assertSent(fn (Request $r) => $r['act'] === 'UpdateNilaiPerkuliahanKelas' && $r['key']['id_registrasi_mahasiswa'] === 'regm-2025000001'
        && $r['record'] == ['nilai_angka' => 85, 'nilai_huruf' => 'A', 'nilai_indeks' => 4]);
    expect(MapRecord::query()->where('entity', 'mahasiswa')->where('local_id', $w['ani']->id)->first()->ids)
        ->toBe(['id_mahasiswa' => 'mhs-3201010101060001', 'id_registrasi_mahasiswa' => 'regm-2025000001']);

    // Changed biodata → UpdateBiodataMahasiswa with the stored key, no second registration.
    $w['ani']->forceFill(['tempat_lahir' => 'Bogor'])->save();
    app(Sync::class)->start(['mahasiswa'], false, null);
    Http::assertSent(fn (Request $r) => $r['act'] === 'UpdateBiodataMahasiswa' && $r['key'] === ['id_mahasiswa' => 'mhs-3201010101060001'] && $r['record']['tempat_lahir'] === 'Bogor');

    // A later dry run of just the participants still knows Budi's biodata failed.
    $dry = app(Sync::class)->start(['peserta_kelas', 'nilai'], true, null)->refresh();
    expect(Log::query()->where('run_id', $dry->id)->pluck('status')->sort()->values()->all())->toBe(['error', 'error', 'skip', 'skip'])
        ->and(Log::query()->where('run_id', $dry->id)->where('status', 'error')->pluck('message')->unique()->all())
        ->toBe([__('feeder::feeder.err.dependency', ['entity' => __('siakad::siakad.feeder.entities.mahasiswa'), 'id' => '2025000002 Mhs 2025000002'])]);
    expect(Http::recorded(fn (Request $r) => $r['act'] === 'InsertRiwayatPendidikanMahasiswa'))->toHaveCount(1);
});

it('dry-runs every Siakad entity without contacting Feeder', function () {
    feederDunia();
    Http::fake();
    $run = app(Sync::class)->start(array_keys(app(Sync::class)->entities()), true, null)->refresh();
    expect($run->status)->toBe(Run::SELESAI)->and($run->ok)->toBeGreaterThan(0)
        ->and(Log::query()->where('entity', 'mahasiswa')->where('status', 'error')->count())->toBe(1) // validation still runs
        ->and(Log::query()->where('entity', 'peserta_kelas')->pluck('status')->sort()->values()->all())->toBe(['dry', 'error']) // Budi's rows follow his failed biodata
        ->and(MapRecord::query()->count())->toBe(0);
    Http::assertNothingSent();
});

it('lets only BAAK and admin open the Feeder page', function () {
    $prodi = prodi('55201');
    foreach (['admin', 'baak'] as $role) {
        $this->actingAs(siakadUser($role))->get(route('dk.feeder.admin.index'))->assertOk();
    }
    foreach (['kaprodi', 'dosen', 'mahasiswa', 'keuangan'] as $role) {
        $u = siakadUser($role);
        $this->actingAs($u)->get(route('dk.feeder.admin.index'))->assertForbidden();
        Livewire::actingAs($u)->test(FeederPage::class)->assertForbidden();
    }
    $baak = siakadUser('baak');
    Livewire::actingAs($baak)->test(FeederPage::class)->set('dryRun', true)->call('start')->assertRedirect();
    expect(Run::query()->sole()->user_id)->toBe($baak->id);
});

it('sends term activity and graduates, limited to the chosen term, and deletes dropped KRS rows', function () {
    $w = feederDunia();
    siakadFakeFeeder();
    Tagihan::withoutDataScope()->create(['mahasiswa_id' => $w['ani']->id, 'prodi_id' => $w['prodi']->id, 'semester_id' => $w['semester']->id,
        'jenis' => 'ukt', 'subtotal' => 5000000, 'total' => 5000000]);
    $lama = semester(2024, 2, false);
    kelas(mk($w['prodi'], 'IF001', 2), $lama, 'L');
    $all = array_keys(app(Sync::class)->entities());
    app(Sync::class)->start($all, false, null);

    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertPerkuliahanMahasiswa' && $r['record'] == ['id_registrasi_mahasiswa' => 'regm-2025000001', 'id_semester' => $w['semester']->kode,
        'id_status_mahasiswa' => 'A', 'ips' => 4, 'ipk' => 4, 'sks_semester' => 3, 'total_sks' => 3, 'biaya_kuliah_smt' => 5000000]);
    expect(Http::recorded(fn (Request $r) => $r['act'] === 'InsertKelasKuliah'))->toHaveCount(1); // only the active term's class
    expect(MapRecord::query()->where('entity', 'kelas')->value('scope'))->toBe($w['semester']->kode);

    // The chosen (older) term: its class goes, the active term's rows are not deleted.
    $old = app(Sync::class)->start(['kelas', 'peserta_kelas'], false, null, ['period' => (string) $lama->id])->refresh();
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertKelasKuliah' && $r['record']['id_semester'] === $lama->kode && $r['record']['nama_kelas_kuliah'] === 'L');
    expect(Log::query()->where('run_id', $old->id)->where('status', 'deleted')->count())->toBe(0);

    // Ani drops the class → her participant row is deleted in Feeder.
    DB::table('sia_krs_detail')->where('krs_id', Krs::withoutDataScope()->where('mahasiswa_id', $w['ani']->id)->value('id'))->delete();
    $run = app(Sync::class)->start(['peserta_kelas'], false, null)->refresh();
    Http::assertSent(fn (Request $r) => $r['act'] === 'DeletePesertaKelasKuliah' && $r['key'] === ['id_kelas_kuliah' => 'kls-1', 'id_registrasi_mahasiswa' => 'regm-2025000001']);
    expect(Log::query()->where('run_id', $run->id)->where('status', 'deleted')->value('label'))->toContain('2025000001');

    // Graduation needs the yudisium decree.
    $w['ani']->changeStatus('lulus', 'Yudisium', '2026-08-01');
    $grad = app(Sync::class)->start(['lulus_keluar'], false, null)->refresh();
    expect(Log::query()->where('run_id', $grad->id)->value('message'))->toContain(__('siakad::siakad.mahasiswa.nomor_sk_yudisium'));
    $w['ani']->forceFill(['nomor_sk_yudisium' => 'SK/01/2026', 'tanggal_sk_yudisium' => '2026-07-30', 'nomor_ijazah' => 'IJZ-1'])->save();
    app(Sync::class)->retryErrors($grad, null);
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertMahasiswaLulusDO' && $r['record']['id_registrasi_mahasiswa'] === 'regm-2025000001'
        && $r['record']['id_jenis_keluar'] === '1' && $r['record']['tanggal_keluar'] === '2026-08-01' && $r['record']['nomor_sk_yudisium'] === 'SK/01/2026' && $r['record']['id_periode_keluar'] === $w['semester']->kode);
});

it('checks synced students and term activity against Feeder without writing', function () {
    $w = feederDunia();
    siakadFakeFeeder();
    Tagihan::withoutDataScope()->create(['mahasiswa_id' => $w['ani']->id, 'prodi_id' => $w['prodi']->id, 'semester_id' => $w['semester']->id,
        'jenis' => 'ukt', 'subtotal' => 5000000, 'total' => 5000000]);
    app(Sync::class)->start(array_keys(app(Sync::class)->entities()), false, null);
    $writes = count(Http::recorded(fn (Request $r) => ! str_starts_with((string) $r['act'], 'Get')));

    $run = app(Sync::class)->start(['mahasiswa', 'aktivitas_kuliah', 'dosen'], false, null, [], Run::CHECK)->refresh();
    expect($run->entities)->toBe(['mahasiswa', 'aktivitas_kuliah']); // dosen is not checkable
    $ani = Log::query()->where('run_id', $run->id)->where('entity', 'mahasiswa')->where('local_id', $w['ani']->id)->first();
    expect($ani->status)->toBe('diff')->and($ani->message)->toBe(__('feeder::feeder.check.field', ['field' => 'tempat_lahir', 'local' => 'Bandung', 'feeder' => 'Bogor'])); // dates/ids normalised
    expect(Log::query()->where('run_id', $run->id)->where('entity', 'aktivitas_kuliah')->where('local_id', $w['ani']->id.':'.$w['semester']->id)->value('status'))->toBe('ok')
        ->and(Log::query()->where('run_id', $run->id)->where('local_id', $w['budi']->id)->value('message'))->toBe(__('feeder::feeder.check.not_synced'));
    expect(count(Http::recorded(fn (Request $r) => ! str_starts_with((string) $r['act'], 'Get'))))->toBe($writes);
});

it('takes religion, entry type and admission path ids from the pulled Feeder references', function () {
    $w = feederDunia();
    siakadFakeFeeder();
    foreach ([['agama', '15', 'Islam'], ['agama', '16', 'Budha'], ['jenis_daftar', '11', 'Peserta didik baru'], ['jenis_daftar', '12', 'Pindahan'], ['jalur_masuk', '5', 'SNBT']] as [$kind, $id, $name]) {
        Reference::query()->create(['kind' => $kind, 'ref_id' => $id, 'name' => $name]);
    }
    $w['ani']->forceFill(['agama' => 'buddha', 'status_masuk' => 'pindahan', 'id_jalur_masuk' => '5'])->save();
    app(Sync::class)->start(['prodi', 'mahasiswa'], false, null);
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertBiodataMahasiswa' && $r['record']['id_agama'] === 16);
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertRiwayatPendidikanMahasiswa' && $r['record']['id_jenis_daftar'] === '12' && $r['record']['id_jalur_daftar'] === '5');
});
