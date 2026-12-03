<?php

use App\Models\User;
use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Modules\ImportExport\Import\ImporterRegistry;
use Digitalku\Modules\ImportExport\ImportManager;
use Digitalku\Modules\ImportExport\ImportRecord;
use Illuminate\Http\UploadedFile;

/** Shared helpers for the Siakad feature tests. */
function siakadUser(string $role, array $attributes = []): User
{
    static $n = 0;
    $n++;
    app(PermissionRegistry::class)->sync();
    $user = User::create($attributes + ['name' => ucfirst($role).' '.$n, 'username' => $role.$n, 'email' => "{$role}{$n}@x.test", 'password' => 'Secret123']);
    $user->assignRole($role);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

function prodi(string $kode, ?Fakultas $fakultas = null): Prodi
{
    $fakultas ??= Fakultas::create(['kode' => 'F'.$kode, 'nama' => ['id' => 'Fakultas '.$kode]]);

    return Prodi::create(['fakultas_id' => $fakultas->id, 'kode' => $kode, 'nama' => ['id' => 'Prodi '.$kode, 'en' => 'Program '.$kode], 'jenjang' => 'S1']);
}

function mk(Prodi $prodi, string $kode, int $sks = 3): MataKuliah
{
    return MataKuliah::create(['prodi_id' => $prodi->id, 'kode' => $kode, 'nama' => ['id' => 'MK '.$kode], 'sks_tatap_muka' => $sks]);
}

function semester(int $tahun = 2025, int $jenis = 1, bool $aktif = true): Semester
{
    $s = Semester::create(['tahun' => $tahun, 'jenis' => $jenis]);
    if ($aktif) {
        $s->activate();
    }

    return $s;
}

function kelas(MataKuliah $mk, Semester $semester, string $nama = 'A'): Kelas
{
    return Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'prodi_id' => $mk->prodi_id, 'nama' => $nama]);
}

function mahasiswa(string $nim, int $prodiId, array $attributes = []): Mahasiswa
{
    return Mahasiswa::create($attributes + ['nim' => $nim, 'nama' => 'Mhs '.$nim, 'prodi_id' => $prodiId, 'angkatan' => 2025]);
}

/** A signed-in account for a lecturer / student record (role + "self" scope, like the real flow). */
function akunUntuk(Dosen|Mahasiswa $orang): User
{
    app(PermissionRegistry::class)->sync();
    $role = $orang instanceof Dosen ? 'dosen' : 'mahasiswa';
    $username = $orang instanceof Dosen ? (string) $orang->nidn : $orang->nim;
    $user = app(Akun::class)->sync(null, $username, $orang->nama, null, $role, true, 'x')['user'];
    $user->forceFill(['password_change_required' => false])->save();
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');
    $orang->forceFill(['user_id' => $user->getKey()])->saveQuietly();

    return User::query()->findOrFail($user->getKey());
}

function krsSemester(bool $open = true): Semester
{
    $s = Semester::create(['tahun' => 2025, 'jenis' => 1,
        'krs_mulai' => $open ? now()->subDay() : now()->subMonth(), 'krs_selesai' => $open ? now()->addWeek() : now()->subWeeks(2)]);
    $s->activate();

    return $s;
}

/** The `data-help` attribute the help tour highlights, as rendered for a Siakad lang key. */
function helpMark(string $key): string
{
    return 'data-help="'.e(__('siakad::siakad.'.$key)).'"';
}

/**
 * Store, preview and run a CSV import as $user.
 *
 * @param  list<list<string>>  $rows
 * @return array{preview: array<string, mixed>, record: ImportRecord}
 */
function importCsv(User $user, string $importer, array $rows, string $mode = 'create'): array
{
    $csv = implode("\n", array_map(fn (array $r) => implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $r)), $rows));
    $manager = app(ImportManager::class);
    $record = $manager->store(UploadedFile::fake()->createWithContent('data.csv', $csv), app(ImporterRegistry::class)->get($importer), $user->id);
    $preview = $manager->preview($record, $mode);
    $manager->start($record, $mode);

    return ['preview' => $preview, 'record' => $record->refresh()];
}
