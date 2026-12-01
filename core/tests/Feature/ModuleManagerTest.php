<?php

use Digitalku\Core\Modules\ModuleException;
use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

function modules(): ModuleManager
{
    return app(ModuleManager::class);
}

it('discovers modules from configured paths', function () {
    expect(array_keys(modules()->all()))->toBe(['alpha', 'beta', 'gamma']);

    $alpha = modules()->find('alpha');
    expect($alpha->version)->toBe('1.2.0')
        ->and($alpha->title('id'))->toBe('Alfa')
        ->and($alpha->requiredCore)->toBe('^0.1');
});

it('treats modules without a database row as enabled', function () {
    expect(modules()->isEnabled('alpha'))->toBeTrue();
});

it('registers the provider of an enabled module and loads its resources', function () {
    expect(view('alpha::hello')->render())->toContain('Hello from alpha')
        ->and(__('alpha::messages.greeting'))->toBe('Hi alpha')
        ->and(route('dk.alpha.admin.ping', absolute: false))->toBe('/admin/alpha/ping');

    // Module admin pages use the same stack as core admin pages (auth, 2FA, locale).
    $this->get('/admin/alpha/ping')->assertRedirect(route('dk.login'));
    $this->actingAs(makeUser())->get('/admin/alpha/ping')->assertOk()->assertSee('alpha-admin');
    expect(app('router')->getRoutes()->getByName('dk.alpha.admin.ping')->gatherMiddleware())->toContain('auth', 'dk.2fa', 'dk.locale');
});

it('reports unmet requirements', function () {
    $problems = modules()->unmetRequirements(modules()->find('gamma'));

    expect($problems)->toHaveCount(2)
        ->and($problems[0])->toContain('requires core ^9.0')
        ->and($problems[1])->toContain('missing');

    expect(modules()->unmetRequirements(modules()->find('beta')))->toBe([]);
});

it('refuses to enable a module with unmet requirements', function () {
    modules()->enable('gamma');
})->throws(ModuleException::class, 'cannot be enabled');

it('enables a module and runs its migrations', function () {
    modules()->enable('alpha');

    expect(Schema::hasTable('dk_alpha_items'))->toBeTrue()
        ->and(modules()->isEnabled('alpha'))->toBeTrue();

    $this->assertDatabaseHas('dk_modules', ['name' => 'alpha', 'version' => '1.2.0', 'enabled' => true]);
});

it('disables a module and keeps the state in the cache file', function () {
    modules()->disable('gamma');

    expect(modules()->isEnabled('gamma'))->toBeFalse()
        ->and(array_keys(modules()->enabled()))->toBe(['alpha', 'beta']);

    $cached = require modules()->cachePath();
    expect($cached['states']['gamma'])->toBeFalse();
});

it('refuses to disable a module required by an enabled module', function () {
    modules()->disable('alpha');
})->throws(ModuleException::class, 'required by: beta');

it('requires dependencies to be enabled', function () {
    modules()->disable('beta');
    modules()->disable('alpha');

    expect(modules()->unmetRequirements(modules()->find('beta')))
        ->toBe(['requires module alpha to be enabled']);
});

it('syncs newly discovered modules into the database', function () {
    $changed = modules()->sync();

    expect($changed)->toBe(['alpha', 'beta', 'gamma']);
    $this->assertDatabaseCount('dk_modules', 3);
    expect(modules()->sync())->toBe([]);
});

it('lists modules on the command line', function () {
    $this->artisan('dk:module:list')
        ->expectsOutputToContain('alpha')
        ->expectsOutputToContain('requires core ^9.0')
        ->assertSuccessful();
});

it('enables and disables modules on the command line', function () {
    $this->artisan('dk:module:disable', ['name' => 'gamma'])->assertSuccessful();
    expect(modules()->isEnabled('gamma'))->toBeFalse();

    $this->artisan('dk:module:enable', ['name' => 'gamma'])->assertFailed();
    $this->artisan('dk:module:disable', ['name' => 'unknown'])->assertFailed();
});

it('uninstalls a module: rolls back migrations, drops permissions, stays uninstalled after sync', function () {
    modules()->enable('alpha');
    Permission::findOrCreate('alpha.items.view');
    expect(Schema::hasTable('dk_alpha_items'))->toBeTrue();

    $this->artisan('dk:module:uninstall', ['name' => 'alpha'])->expectsConfirmation('Uninstall [alpha]? All data stored by this module will be deleted.', 'no')->assertFailed();
    expect(Schema::hasTable('dk_alpha_items'))->toBeTrue();

    $this->artisan('dk:module:uninstall', ['name' => 'beta', '--force' => true])->assertSuccessful();
    $this->artisan('dk:module:uninstall', ['name' => 'alpha', '--force' => true])->assertSuccessful();

    expect(Schema::hasTable('dk_alpha_items'))->toBeFalse()
        ->and(modules()->isInstalled('alpha'))->toBeFalse()
        ->and(modules()->isEnabled('alpha'))->toBeFalse()
        ->and(Permission::query()->where('name', 'alpha.items.view')->exists())->toBeFalse();
    $this->assertDatabaseHas('dk_audit_log', ['event' => 'module.uninstalled']);

    modules()->sync();
    expect(modules()->isEnabled('alpha'))->toBeFalse();

    modules()->enable('alpha');
    expect(modules()->isInstalled('alpha'))->toBeTrue()->and(Schema::hasTable('dk_alpha_items'))->toBeTrue();
});

it('refuses to uninstall a module another installed module needs', function () {
    modules()->sync();
    modules()->uninstall('alpha');
})->throws(ModuleException::class, 'required by: beta');

it('clears the module cache through optimize:clear', function () {
    $manager = app(ModuleManager::class);
    $manager->rebuildCache();
    expect(is_file($manager->cachePath()))->toBeTrue();

    $this->artisan('optimize:clear')->assertSuccessful();

    expect(is_file($manager->cachePath()))->toBeFalse();
});
