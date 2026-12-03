<?php

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Krs\Models\KrsDetail;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => app()->setLocale('id'));

it('imports courses by program + code, from a single SKS column or the breakdown, and updates them', function () {
    $baak = siakadUser('baak');
    $this->actingAs($baak);
    $p1 = prodi('55201');
    $p2 = prodi('57201');

    $result = importCsv($baak, 'siakad.matakuliah', [
        ['Kode', 'Nama', 'Prodi', 'SKS', 'SKS Praktikum', 'Jenis'],
        ['IF101', 'Algoritma', '55201', '3', '', 'Wajib'],
        ['IF101', 'Algoritma SI', '57201', '', '2', 'pilihan'],
        ['IF102', 'Tanpa SKS', '55201', '', '', ''],
        ['IF103', 'Jenis Salah', '55201', '2', '', 'inti'],
    ]);

    expect($result['preview']['counts'])->toBe(['create' => 2, 'update' => 0, 'skip' => 0, 'fail' => 2])
        ->and($result['preview']['rows'][2]['errors'])->toHaveKey('sks')
        ->and($result['preview']['rows'][3]['errors'])->toHaveKey('jenis');
    $mk = MataKuliah::query()->where('prodi_id', $p1->id)->where('kode', 'IF101')->firstOrFail();
    expect([$mk->sks, $mk->sks_tatap_muka, $mk->jenis, $mk->getTranslation('nama', 'id')])->toBe([3, 3, 'wajib', 'Algoritma'])
        ->and(MataKuliah::query()->where('prodi_id', $p2->id)->value('sks'))->toBe(2);

    importCsv($baak, 'siakad.matakuliah', [['Kode', 'Nama', 'Prodi', 'SKS'], ['IF101', 'Algoritma & Pemrograman', '55201', '4']], 'upsert');
    expect($mk->refresh()->only(['sks', 'jenis']))->toBe(['sks' => 4, 'jenis' => 'wajib'])
        ->and($mk->getTranslation('nama', 'id'))->toBe('Algoritma & Pemrograman');
});

it('imports classes with lecturers and slots, refusing clashes and unclear courses', function () {
    $baak = siakadUser('baak');
    $this->actingAs($baak);
    $p1 = prodi('55201');
    $p2 = prodi('57201');
    $s = semester(2025, 1);
    mk($p1, 'IF101');
    mk($p1, 'IF102');
    mk($p1, 'UM100');
    mk($p2, 'UM100');
    $budi = Dosen::create(['nidn' => '0011223344', 'nama' => 'Budi', 'prodi_id' => $p1->id]);
    Ruang::create(['kode' => 'R101', 'nama' => 'Ruang 101', 'kapasitas' => 40, 'aktif' => true]);

    $result = importCsv($baak, 'siakad.kelas', [
        ['Semester', 'Kode MK', 'Prodi', 'Kelas', 'Kuota', 'Dosen', 'Jadwal'],
        ['20251', 'IF101', '', 'a', '40', '0011223344', 'Senin 07:30-09:10 R101; Rabu 10:00-11:40'],
        ['20251', 'IF102', '', 'A', '', '0011223344', 'Senin 08:00-09:40'], // Budi already teaches then
        ['20251', 'UM100', '', 'A', '', '', ''],                             // code in two programs
        ['20251', 'UM100', '57201', 'A', '', '', 'Funday 07:00-08:00'],
        ['2025/2026 Ganjil', 'UM100', '57201', 'B', '', '', 'Selasa 07:00-08:40 R101'],
    ]);

    expect($result['preview']['counts'])->toBe(['create' => 3, 'update' => 0, 'skip' => 0, 'fail' => 2])
        ->and($result['preview']['rows'][2]['errors'])->toHaveKey('kode_mk')
        ->and($result['preview']['rows'][3]['errors'])->toHaveKey('jadwal')
        ->and($result['record']->failed)->toBe(3); // the clash is found when the first row is saved

    $kelas = Kelas::query()->where('nama', 'A')->whereHas('mataKuliah', fn ($q) => $q->where('kode', 'IF101'))->with(['dosen', 'jadwal'])->firstOrFail();
    expect([$kelas->semester_id, $kelas->kuota, $kelas->prodi_id])->toBe([$s->id, 40, $p1->id])
        ->and($kelas->dosen->pluck('id')->all())->toBe([$budi->id])
        ->and($kelas->jadwal->map(fn ($j) => $j->hari.' '.$j->jam_mulai)->sort()->values()->all())->toBe(['1 07:30:00', '3 10:00:00'])
        ->and(Kelas::query()->where('nama', 'B')->value('prodi_id'))->toBe($p2->id);

    importCsv($baak, 'siakad.kelas', [['Semester', 'Kode MK', 'Kelas', 'Jadwal'], ['20251', 'IF101', 'A', 'Jumat 13:00-14:40; Senin 07:30-09:10 R101']], 'upsert');
    expect($kelas->jadwal()->count())->toBe(3);
});

it('imports past grades into the transcript and refuses the running term', function () {
    $baak = siakadUser('baak');
    $this->actingAs($baak);
    $p = prodi('55201');
    $lalu = semester(2024, 1, false);
    semester(2025, 1); // active
    $if101 = mk($p, 'IF101', 3);
    mk($p, 'IF102', 2);
    $ani = mahasiswa('2401', $p->id, ['angkatan' => 2024]);

    $result = importCsv($baak, 'siakad.nilai', [
        ['NIM', 'Semester', 'Kode MK', 'Nilai huruf', 'Nilai angka'],
        ['2401', '20241', 'IF101', 'A', ''],
        ['2401', '20241', 'IF102', '', '72'],
        ['2401', '20251', 'IF101', 'B', ''],
        ['2401', '20241', 'IF999', 'B', ''],
        ['2401', '20241', 'IF101', 'Z', ''],
        ['9999', '20241', 'IF101', 'A', ''],
    ]);

    expect($result['preview']['counts'])->toBe(['create' => 2, 'update' => 0, 'skip' => 0, 'fail' => 4])
        ->and($result['preview']['rows'][2]['errors'])->toHaveKey('semester')
        ->and($result['preview']['rows'][3]['errors'])->toHaveKey('kode_mk')
        ->and($result['preview']['rows'][4]['errors'])->toHaveKey('nilai_huruf')
        ->and($result['preview']['rows'][5]['errors'])->toHaveKey('nim');

    $krs = Krs::withoutDataScope()->where('mahasiswa_id', $ani->id)->where('semester_id', $lalu->id)->firstOrFail();
    expect($krs->status)->toBe(Krs::DISETUJUI)
        ->and(KrsDetail::query()->where('krs_id', $krs->id)->orderBy('mata_kuliah_id')->get(['nilai_huruf', 'bobot'])->map(fn ($d) => $d->nilai_huruf.'='.(float) $d->bobot)->all())->toBe(['A=4', 'B=3'])
        ->and(Kelas::query()->where('mata_kuliah_id', $if101->id)->firstOrFail()->nilai_dikunci_at)->not->toBeNull()
        ->and(app(Rekap::class)->ipk($ani))->toMatchArray(['ipk' => 3.6, 'sks' => 5]);

    importCsv($baak, 'siakad.nilai', [['NIM', 'Semester', 'Kode MK', 'Nilai huruf'], ['2401', '20241', 'IF101', 'B']], 'upsert');
    expect(app(Rekap::class)->ipk($ani)['ipk'])->toBe(3.0);
});

it('does not lock an old class that still has ungraded students of its own', function () {
    $baak = siakadUser('baak');
    $this->actingAs($baak);
    $p = prodi('55201');
    $lalu = semester(2024, 1, false);
    semester(2025, 1);
    $mk = mk($p, 'IF101');
    $kelas = kelas($mk, $lalu);
    $budi = mahasiswa('2402', $p->id);
    $krs = Krs::withoutDataScope()->forceCreate(['mahasiswa_id' => $budi->id, 'semester_id' => $lalu->id, 'prodi_id' => $p->id, 'batas_sks' => 24, 'status' => Krs::DISETUJUI]);
    KrsDetail::query()->create(['krs_id' => $krs->id, 'kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'sks' => 3]);
    mahasiswa('2401', $p->id);

    $result = importCsv($baak, 'siakad.nilai', [['NIM', 'Semester', 'Kode MK', 'Nilai huruf', 'Kelas'], ['2401', '20241', 'IF101', 'A', ''], ['2401', '20241', 'IF101', 'A', 'MIG']]);

    expect($result['preview']['rows'][0]['errors'])->toHaveKey('nim')
        ->and($result['record']->created)->toBe(1)
        ->and($kelas->refresh()->nilai_dikunci_at)->toBeNull();
});

it('keeps students and courses of other programs out of a scoped import', function () {
    $p1 = prodi('55201');
    $p2 = prodi('57201');
    semester(2024, 1, false);
    semester(2025, 1);
    mk($p2, 'SI101');
    mahasiswa('2402', $p2->id);
    $baak = siakadUser('baak');
    app(DataScopes::class)->set($baak, 'baak', ['prodi' => [$p1->id]]);
    $this->actingAs($baak);

    $nilai = importCsv($baak, 'siakad.nilai', [['NIM', 'Semester', 'Kode MK', 'Nilai huruf'], ['2402', '20241', 'SI101', 'A']]);
    $mk = importCsv($baak, 'siakad.matakuliah', [['Kode', 'Nama', 'Prodi', 'SKS'], ['SI102', 'Luar', '57201', '3']]);

    expect($nilai['preview']['rows'][0]['errors'])->toHaveKey('nim')
        ->and($mk['preview']['rows'][0]['errors'])->toHaveKey('prodi')
        ->and(MataKuliah::withoutDataScope()->where('kode', 'SI102')->exists())->toBeFalse();
});

it('offers course, class and past grade imports on the course and class pages', function () {
    $this->actingAs(siakadUser('baak'));

    $this->get(route('dk.siakad.admin.matakuliah'))->assertOk()->assertSee(route('dk.import-export.admin.import', 'siakad.matakuliah'), false);
    $this->get(route('dk.siakad.admin.kelas'))->assertOk()->assertSee(route('dk.import-export.admin.import', 'siakad.kelas'), false)
        ->assertSee(route('dk.import-export.admin.import', 'siakad.nilai'), false);
});
