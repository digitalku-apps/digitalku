<?php

use Digitalku\Core\Modules\ModuleManager;
use Digitalku\Core\Modules\ModulesPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => app(ModuleManager::class)->sync());

it('lists modules with their state', function () {
    $this->actingAs(makeSuperAdmin())->get(route('dk.admin.modules.index'))
        ->assertOk()
        ->assertSee('Alfa')
        ->assertSee(__('dk::modules.status.enabled'))
        ->assertSee(__('dk::modules.needed_by', ['modules' => 'beta']))
        ->assertSee('requires core ^9.0');
});

it('lets admins view but not manage', function () {
    $admin = makeUser(roles: ['admin']);
    $admin->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');
    $this->actingAs($admin)->get(route('dk.admin.modules.index'))->assertOk()->assertDontSee(__('dk::modules.actions.uninstall'));
    Livewire::test(ModulesPage::class)->call('disable', 'beta')->assertForbidden();

    $this->actingAs(makeUser())->get(route('dk.admin.modules.index'))->assertForbidden();
});

it('enables and disables a module', function () {
    $this->actingAs(makeSuperAdmin());

    Livewire::test(ModulesPage::class)->call('disable', 'alpha')->assertDispatched('dk-toast', type: 'danger');
    expect(app(ModuleManager::class)->isEnabled('alpha'))->toBeTrue();

    Livewire::test(ModulesPage::class)->call('disable', 'beta')->assertRedirect(route('dk.admin.modules.index'));
    expect(app(ModuleManager::class)->isEnabled('beta'))->toBeFalse()
        ->and(session('dk.toast.message'))->toContain('beta');
    $this->assertDatabaseHas('dk_audit_log', ['event' => 'module.disabled']);

    Livewire::test(ModulesPage::class)->call('enable', 'beta')->assertRedirect();
    expect(app(ModuleManager::class)->isEnabled('beta'))->toBeTrue();
});

it('asks for the password before uninstalling', function () {
    $this->actingAs(makeSuperAdmin());
    app(ModuleManager::class)->disable('beta');

    Livewire::test(ModulesPage::class)->call('uninstall', 'beta')->assertRedirect(route('dk.password.confirm'));
    expect(app(ModuleManager::class)->isInstalled('beta'))->toBeTrue();

    session(['auth.password_confirmed_at' => time()]);
    Livewire::test(ModulesPage::class)->call('uninstall', 'beta')->assertRedirect(route('dk.admin.modules.index'));
    Livewire::test(ModulesPage::class)->call('uninstall', 'alpha')->assertRedirect();

    expect(app(ModuleManager::class)->isInstalled('alpha'))->toBeFalse()
        ->and(Schema::hasTable('dk_alpha_items'))->toBeFalse();
    $this->get(route('dk.admin.modules.index'))->assertSee(__('dk::modules.status.not_installed'))->assertSee(__('dk::modules.actions.install'));
});
