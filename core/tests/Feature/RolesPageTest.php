<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Roles\RoleForm;
use Digitalku\Core\Access\Roles\RolesTable;
use Digitalku\Core\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeAdmin(): User
{
    $admin = makeUser(roles: ['admin']);
    $admin->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $admin;
}

it('lists roles with user and permission counts', function () {
    $this->actingAs(makeSuperAdmin());
    makeUser(roles: ['admin']);

    $this->get(route('dk.admin.roles.index'))->assertOk()->assertSee(__('dk::roles.add'));
    Livewire::test(RolesTable::class)
        ->assertSee('Super Admin')
        ->assertSee(__('dk::roles.type.system'))
        ->assertSee(__('dk::roles.all'))
        ->assertSee('roles.name', false);
});

it('creates a custom role with permissions from the matrix', function () {
    $this->actingAs(makeSuperAdmin());

    Livewire::test(RoleForm::class)
        ->assertSee('data-permission-matrix', false)
        ->set('data.name', 'Staf TU')
        ->set('data.permissions', ['core.users.view', 'core.audit.view', 'bogus.perm'])
        ->call('submit')
        ->assertHasErrors('data.permissions.2');

    Livewire::test(RoleForm::class)
        ->set('data.name', 'Staf TU')
        ->set('data.permissions', ['core.users.view', 'core.audit.view'])
        ->call('submit')
        ->assertHasNoErrors();

    $role = Role::findByName('Staf TU');
    expect($role->permissions->pluck('name')->sort()->values()->all())->toBe(['core.audit.view', 'core.users.view']);
    $this->assertDatabaseHas('dk_audit_log', ['event' => 'access.role_created']);
});

it('protects system roles and super admin', function () {
    $this->actingAs(makeSuperAdmin());
    $super = Role::findByName(PermissionRegistry::SUPER_ADMIN);
    $admin = Role::findByName(PermissionRegistry::ADMIN);

    Livewire::test(RoleForm::class)->call('open', ['id' => $super->id])->assertForbidden();

    Livewire::test(RoleForm::class)->call('open', ['id' => $admin->id])
        ->assertSet('data.name', 'admin')
        ->set('data.name', 'renamed')
        ->set('data.permissions', ['core.users.view'])
        ->call('submit')->assertHasNoErrors();
    expect($admin->fresh()->name)->toBe('admin')
        ->and($admin->fresh()->permissions->pluck('name')->all())->toBe(['core.users.view']);

    Livewire::test(RolesTable::class)->call('runAction', 'delete', $admin->id)->assertForbidden();
});

it('stops admins from granting permissions they lack or editing their own role', function () {
    $actor = makeAdmin();
    $this->actingAs($actor);
    $custom = Role::create(['name' => 'Operator', 'guard_name' => 'web']);
    $custom->givePermissionTo('core.modules.manage'); // granted earlier by a super admin

    Livewire::test(RoleForm::class)->call('open', ['id' => Role::findByName('admin')->id])->assertForbidden();

    Livewire::test(RoleForm::class)->call('open', ['id' => $custom->id])
        ->set('data.permissions', ['core.users.view', 'core.settings.system'])
        ->call('submit')->assertHasNoErrors();

    expect($custom->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['core.modules.manage', 'core.users.view']);
});

it('deletes a custom role', function () {
    $this->actingAs(makeSuperAdmin());
    $role = Role::create(['name' => 'Tamu', 'guard_name' => 'web']);
    $user = makeUser(roles: ['Tamu']);

    Livewire::test(RolesTable::class)->call('runAction', 'delete', $role->id)->assertDispatched('dk-toast');

    expect(Role::query()->where('name', 'Tamu')->exists())->toBeFalse()
        ->and($user->fresh()->getRoleNames()->all())->toBe([]);
    $this->assertDatabaseHas('dk_audit_log', ['event' => 'access.role_deleted']);
});
