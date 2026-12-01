<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function menuKeys(?User $user): array
{
    $keys = [];

    foreach (app(MenuRegistry::class)->tree($user) as $group) {
        foreach ($group['items'] as $entry) {
            $keys[] = $entry['item']->key;
            foreach ($entry['children'] as $child) {
                $keys[] = $entry['item']->key.'>'.$child->key;
            }
        }
    }

    return $keys;
}

function userWithRole(string $role): User
{
    app(PermissionRegistry::class)->sync();
    $user = User::create(['name' => 'Test', 'email' => uniqid().'@example.test', 'password' => 'secret']);
    $user->assignRole($role);

    return $user;
}

it('shows only items without permissions to plain users', function () {
    expect(menuKeys(userWithRole('user')))->toBe(['dashboard']);
});

it('filters items by permission and hides empty containers', function () {
    $keys = menuKeys(userWithRole('admin'));

    expect($keys)->toContain('dashboard', 'users', 'roles', 'settings', 'modules', 'alpha.items', 'tools>audit')
        ->not->toContain('tools>logs');
});

it('shows everything to super admins in group order', function () {
    app()->setLocale('en');
    $tree = app(MenuRegistry::class)->tree(userWithRole('super-admin'));

    expect(array_column($tree, 'key'))->toBe(['main', 'alpha', 'system'])
        ->and($tree[2]['label'])->toBe('System')
        ->and(menuKeys(userWithRole('super-admin')))->toContain('tools>logs');
});

it('resolves labels, urls and active state', function () {
    app()->setLocale('id');
    $item = app(MenuRegistry::class)->item('alpha.items');

    expect($item->getLabel())->toBe('Item')
        ->and($item->getUrl())->toEndWith('/admin/alpha/ping')
        ->and(app(MenuRegistry::class)->item('users')->getUrl())->toBeNull(); // route not defined yet

    $this->get('/admin/alpha/ping');
    expect($item->isActive())->toBeTrue();
});

it('hides permission items from guests', function () {
    expect(menuKeys(null))->toBe(['dashboard']);
});
