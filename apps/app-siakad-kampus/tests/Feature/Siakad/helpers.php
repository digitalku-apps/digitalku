<?php

use App\Models\User;
use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Access\PermissionRegistry;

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
