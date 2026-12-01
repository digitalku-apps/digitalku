<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/**
 * @param  array<string, mixed>  $attributes
 * @param  list<string>  $roles
 */
function makeUser(array $attributes = [], array $roles = []): User
{
    static $n = 0;
    $n++;

    $user = User::create($attributes + [
        'name' => 'User '.$n,
        'username' => 'user'.$n,
        'email' => 'user'.$n.'@example.test',
        'password' => 'Secret123',
    ]);

    if ($roles !== []) {
        app(PermissionRegistry::class)->sync();
        $user->assignRole($roles);
    }

    return $user;
}

function makeSuperAdmin(array $attributes = []): User
{
    $user = makeUser($attributes, [PermissionRegistry::SUPER_ADMIN]);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}
