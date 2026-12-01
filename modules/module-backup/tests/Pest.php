<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Modules\Backup\Tests\Fixtures\User;
use Digitalku\Modules\Backup\Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseMigrations;

pest()->extend(TestCase::class)->use(DatabaseMigrations::class)->in('Feature', 'Unit');

function makeUser(string $username, bool $superAdmin = false): User
{
    $user = User::create(['name' => ucfirst($username), 'username' => $username, 'email' => "{$username}@example.test", 'password' => 'Secret123']);
    if ($superAdmin) {
        app(PermissionRegistry::class)->sync();
        $user->assignRole(PermissionRegistry::SUPER_ADMIN);
        $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');
    }

    return $user;
}
