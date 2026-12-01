<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\Users\UserForm;
use Digitalku\Core\Users\UserGuard;
use Digitalku\Core\Users\UserPasswordForm;
use Digitalku\Core\Users\UsersTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistry::class)->role('kaprodi', 'Kaprodi')->role('mahasiswa', 'Mahasiswa');
    app(PermissionRegistry::class)->sync();
    app(ScopeRegistry::class)->type('prodi', 'Prodi')->options(fn () => [1 => 'Informatika', 2 => 'Sipil']);
    app(ScopeRegistry::class)->forRole('kaprodi', ['prodi'])->forRole('mahasiswa', [ScopeRegistry::SELF]);
});

function confirmedPassword(): array
{
    return ['auth.password_confirmed_at' => now()->getTimestamp()];
}

it('lists users for those allowed to view them', function () {
    makeUser(['name' => 'Budi Santoso']);

    $admin = makeUser([], [PermissionRegistry::ADMIN]);
    $admin->enableTwoFactor('totp', ['x'], 'JBSWY3DPEHPK3PXP');
    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('Budi Santoso');
    $this->actingAs(makeUser())->get('/admin/users')->assertForbidden();
});

it('creates a user with roles and per-role scopes', function () {
    $this->actingAs(makeSuperAdmin());

    Livewire::test(UserForm::class)
        ->set('data.name', 'Kaprodi IF')
        ->set('data.username', 'kaprodi.if')
        ->set('data.password', 'Rahasia123')
        ->set('data.password_confirmation', 'Rahasia123')
        ->set('data.roles', ['kaprodi', 'mahasiswa'])
        ->set('data.'.UserForm::scopeKey('kaprodi', 'prodi'), ['1'])
        ->set('data.'.UserForm::scopeKey('mahasiswa', 'self'), true)
        ->call('submit')->assertHasNoErrors()->assertDispatched('dk-form-saved');

    $user = User::where('username', 'kaprodi.if')->firstOrFail();
    expect($user->hasRole('kaprodi'))->toBeTrue()
        ->and(Hash::check('Rahasia123', $user->password))->toBeTrue()
        ->and(app(DataScopes::class)->assignments($user))->toEqual(['kaprodi' => ['prodi' => ['1']], 'mahasiswa' => ['self' => []]]);
});

it('validates username, password confirmation and roles', function () {
    $this->actingAs(makeSuperAdmin());
    makeUser(['username' => 'taken']);

    Livewire::test(UserForm::class)
        ->set('data.name', 'X')->set('data.username', 'Taken Name')
        ->set('data.password', 'Rahasia123')->set('data.password_confirmation', 'beda')
        ->call('submit')->assertHasErrors(['data.username', 'data.password', 'data.roles']);
});

it('loads, edits and prunes scopes of removed roles', function () {
    $this->actingAs(makeSuperAdmin());
    $user = makeUser(['username' => 'dosen'], ['kaprodi']);
    app(DataScopes::class)->set($user, 'kaprodi', ['prodi' => [2]]);

    Livewire::test(UserForm::class)->call('open', ['id' => $user->id])
        ->assertSet('data.username', 'dosen')
        ->assertSet('data.roles', ['kaprodi'])
        ->assertSet('data.'.UserForm::scopeKey('kaprodi', 'prodi'), ['2'])
        ->set('data.roles', ['mahasiswa'])
        ->call('submit')->assertHasNoErrors();

    $user->refresh();
    expect($user->getRoleNames()->all())->toBe(['mahasiswa'])
        ->and(app(DataScopes::class)->assignments($user))->toBe([])
        ->and(Hash::check('Secret123', $user->password))->toBeTrue();
});

it('only lets a super admin assign or manage super admins', function () {
    $admin = makeUser([], [PermissionRegistry::ADMIN]);
    $super = makeSuperAdmin();

    expect(UserGuard::assignableRoles($admin))->not->toHaveKey(PermissionRegistry::SUPER_ADMIN)
        ->and(UserGuard::assignableRoles($super))->toHaveKey(PermissionRegistry::SUPER_ADMIN)
        ->and(UserGuard::canManage($admin, $super))->toBeFalse();

    $this->actingAs($admin);
    Livewire::test(UserForm::class)->call('open', ['id' => $super->id])->assertForbidden();
});

it('protects the last active super admin', function () {
    $super = makeSuperAdmin();
    $this->actingAs($super);

    Livewire::test(UserForm::class)->call('open', ['id' => $super->id])
        ->set('data.roles', [PermissionRegistry::ADMIN])
        ->call('submit')->assertHasErrors(['data.roles']);

    expect($super->fresh()->hasRole(PermissionRegistry::SUPER_ADMIN))->toBeTrue()
        ->and(UserGuard::canDeactivate($super, $super))->toBeFalse();

    $other = makeSuperAdmin();
    expect(UserGuard::canDeactivate($super, $other))->toBeTrue();
});

it('activates and deactivates users, skipping forbidden ones', function () {
    $admin = makeUser([], [PermissionRegistry::ADMIN]);
    $super = makeSuperAdmin();
    $budi = makeUser(['name' => 'Budi']);
    $this->actingAs($admin);

    Livewire::test(UsersTable::class)->call('runAction', 'deactivate', $budi->id)->assertDispatched('dk-toast');
    expect($budi->fresh()->is_active)->toBeFalse();

    Livewire::test(UsersTable::class)->set('selected', [(string) $budi->id, (string) $super->id, (string) $admin->id])
        ->call('runBulkAction', 'deactivate');
    expect($super->fresh()->is_active)->toBeTrue()->and($admin->fresh()->is_active)->toBeTrue();

    Livewire::test(UsersTable::class)->call('runAction', 'activate', $budi->id);
    expect($budi->fresh()->is_active)->toBeTrue();
});

it('resets 2FA only after a recent password confirmation', function () {
    $admin = makeUser([], [PermissionRegistry::ADMIN]);
    $target = makeUser();
    $target->enableTwoFactor('totp', ['x'], 'JBSWY3DPEHPK3PXP');
    $this->actingAs($admin);

    Livewire::test(UsersTable::class)->call('runAction', 'reset_2fa', $target->id)->assertRedirect(route('dk.password.confirm'));
    expect($target->fresh()->hasTwoFactorEnabled())->toBeTrue();

    session(confirmedPassword());
    Livewire::test(UsersTable::class)->call('runAction', 'reset_2fa', $target->id);
    expect($target->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('does not let an admin reset the 2FA of another admin', function () {
    $admin = makeUser([], [PermissionRegistry::ADMIN]);
    $other = makeUser([], [PermissionRegistry::ADMIN]);
    $other->enableTwoFactor('totp', ['x'], 'JBSWY3DPEHPK3PXP');
    session(confirmedPassword());
    $this->actingAs($admin);

    Livewire::test(UsersTable::class)->call('runAction', 'reset_2fa', $other->id)->assertForbidden();
    expect(UserGuard::canResetTwoFactor(makeSuperAdmin(), $other))->toBeTrue();
});

it('deletes users but never yourself', function () {
    $admin = makeUser([], [PermissionRegistry::ADMIN]);
    $budi = makeUser();
    $this->actingAs($admin);

    Livewire::test(UsersTable::class)->call('runAction', 'delete', $budi->id);
    expect(User::find($budi->id))->toBeNull();

    Livewire::test(UsersTable::class)->call('runAction', 'delete', $admin->id)->assertForbidden();
});

it('sets another user password', function () {
    $this->actingAs(makeUser([], [PermissionRegistry::ADMIN]));
    $budi = makeUser();

    Livewire::test(UserPasswordForm::class)->call('open', ['id' => $budi->id])
        ->set('data.password', 'BaruSekali9')->set('data.password_confirmation', 'BaruSekali9')
        ->call('submit')->assertHasNoErrors();

    expect(Hash::check('BaruSekali9', $budi->fresh()->password))->toBeTrue();
});
