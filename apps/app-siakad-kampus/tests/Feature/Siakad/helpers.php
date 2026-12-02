<?php

use App\Models\User;
use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\Prodi;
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
