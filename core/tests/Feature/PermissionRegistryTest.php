<?php

use Digitalku\Core\Access\AbilityLimit;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function registry(): PermissionRegistry
{
    return app(PermissionRegistry::class);
}

function userWithRoles(string ...$roles): User
{
    $user = User::create(['name' => 'Test', 'email' => uniqid().'@example.test', 'password' => 'secret']);
    $user->assignRole($roles);

    return $user;
}

it('uses dk_ prefixed permission tables', function () {
    expect(config('permission.table_names.roles'))->toBe('dk_roles');
});

it('collects core and module permissions', function () {
    expect(registry()->names())
        ->toContain('core.users.view', 'core.modules.manage', 'alpha.items.view', 'alpha.items.create');
});

it('creates roles and permissions on sync', function () {
    $result = registry()->sync();

    expect($result['roles'])->toContain('super-admin', 'admin', 'user', 'alpha-operator')
        ->and(Permission::count())->toBe(count(registry()->names()));
});

it('applies default grants with exceptions', function () {
    registry()->sync();
    $admin = Role::findByName('admin');

    expect($admin->hasPermissionTo('core.users.view'))->toBeTrue()
        ->and($admin->hasPermissionTo('alpha.items.create'))->toBeTrue()
        ->and($admin->hasPermissionTo('core.modules.manage'))->toBeFalse()
        ->and($admin->hasPermissionTo('core.logs.view'))->toBeFalse()
        ->and(Role::findByName('alpha-operator')->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['alpha.items.create', 'alpha.items.view']);
});

it('does not override grants changed by an administrator', function () {
    registry()->sync();
    Role::findByName('admin')->revokePermissionTo('core.users.delete');

    registry()->sync();

    expect(Role::findByName('admin')->hasPermissionTo('core.users.delete'))->toBeFalse();
});

it('prunes permissions that are no longer registered', function () {
    registry()->sync();
    Permission::create(['name' => 'old.thing.view', 'guard_name' => 'web']);

    expect(registry()->sync()['pruned'])->toBe([])
        ->and(registry()->sync(prune: true)['pruned'])->toBe(['old.thing.view']);
});

it('lets super admins pass every gate check', function () {
    registry()->sync();
    $super = userWithRoles('super-admin');
    $user = userWithRoles('user');

    expect($super->can('core.modules.manage'))->toBeTrue()
        ->and($super->can('anything.at.all'))->toBeTrue()
        ->and($super->isSuperAdmin())->toBeTrue()
        ->and($user->can('core.users.view'))->toBeFalse();
});

it('syncs permissions from the command line', function () {
    $this->artisan('dk:permissions:sync')->assertSuccessful();

    expect(Permission::where('name', 'core.users.view')->exists())->toBeTrue();
});

it('limits a request to the given permissions, Super Admin included', function () {
    $admin = makeSuperAdmin();
    $limit = app(AbilityLimit::class);

    expect($admin->can('core.users.view'))->toBeTrue()->and($admin->can('core.roles.view'))->toBeTrue();

    $limit->limitTo(['core.users.view']);
    expect($admin->can('core.users.view'))->toBeTrue()
        ->and($admin->can('core.roles.view'))->toBeFalse()
        ->and($admin->can('dk.maintenance.bypass'))->toBeTrue(); // not a permission: checked as usual

    $editor = makeUser(roles: [PermissionRegistry::ADMIN]);
    $limit->limitTo(['core.users.view', 'not.granted.anyway']);
    expect($editor->can('core.users.view'))->toBeTrue()->and($editor->can('core.roles.view'))->toBeFalse();

    $limit->clear();
    expect($admin->can('core.roles.view'))->toBeTrue();
});
