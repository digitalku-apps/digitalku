<?php

use App\Models\User;
use Digitalku\Core\Access\PermissionRegistry;

/** Shared helpers for the Desa feature tests. */
function desaUser(string $role, array $attributes = []): User
{
    static $n = 0;
    $n++;
    app(PermissionRegistry::class)->sync();
    $user = User::create($attributes + ['name' => ucfirst($role).' '.$n, 'username' => str_replace('-', '', $role).$n, 'email' => "{$role}{$n}@x.test", 'password' => 'Secret123']);
    $user->assignRole($role);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

function helpMark(string $key): string
{
    return 'data-help="'.e(__('desa::desa.'.$key)).'"';
}
