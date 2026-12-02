<?php

use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Dosen;
use Digitalku\Modules\Feeder\Livewire\FeederPage;
use Digitalku\Modules\Feeder\Models\Log;
use Digitalku\Modules\Feeder\Models\MapRecord;
use Digitalku\Modules\Feeder\Models\Run;
use Digitalku\Modules\Feeder\Sync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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
            'InsertPesertaKelasKuliah', 'UpdateNilaiPerkuliahanKelas', 'UpdateMataKuliah', 'UpdateBiodataMahasiswa' => $ok([]),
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
    $bio = ['jenis_kelamin' => 'L', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2006-01-02', 'agama' => 'islam', 'nama_ibu' => 'Siti'];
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
        ->toBe(['prodi', 'matakuliah', 'dosen', 'mahasiswa', 'kelas', 'dosen_pengajar', 'peserta_kelas', 'nilai']);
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
        ->and(Log::query()->where('local_id', $w['budi']->id)->where('entity', 'mahasiswa')->value('message'))->toContain('NIK')->toContain(__('siakad::siakad.dosen.jenis_kelamin'))->not->toContain('siakad::')
        ->and($w['ani']->fresh()->feeder_id)->toBe('regm-2025000001');
    // Budi's participant / grade rows fail because his registration id is missing; Ani's go through.
    expect(array_count_values($log('peserta_kelas')))->toEqual(['ok' => 1, 'error' => 1])
        ->and(array_count_values($log('nilai')))->toEqual(['ok' => 1, 'error' => 1])
        ->and($log('kelas'))->toEqual([(string) $w['kelas']->id => 'ok'])
        ->and(array_values($log('dosen_pengajar')))->toBe(['ok']);

    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertMataKuliah' && $r['record']['id_prodi'] === 'prodi-1' && $r['record']['sks_mata_kuliah'] === 3 && $r['record']['nama_mata_kuliah'] === 'MK IF101' && $r['record']['id_jenis_mata_kuliah'] === 'A');
    Http::assertSent(fn (Request $r) => $r['act'] === 'InsertBiodataMahasiswa' && $r['record']['id_agama'] === 1 && $r['record']['jenis_kelamin'] === 'L' && $r['record']['id_wilayah'] === '000000');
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
    expect(Http::recorded(fn (Request $r) => $r['act'] === 'InsertRiwayatPendidikanMahasiswa'))->toHaveCount(1);
});

it('dry-runs every Siakad entity without contacting Feeder', function () {
    feederDunia();
    Http::fake();
    $run = app(Sync::class)->start(array_keys(app(Sync::class)->entities()), true, null)->refresh();
    expect($run->status)->toBe(Run::SELESAI)->and($run->ok)->toBeGreaterThan(0)
        ->and(Log::query()->where('entity', 'mahasiswa')->where('status', 'error')->count())->toBe(1) // validation still runs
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
