<?php

use Digitalku\Core\Access\Roles\RoleForm;
use Digitalku\Core\Audit\AuditEntry;
use Digitalku\Core\Auth\Impersonation;
use Digitalku\Core\Users\ProfileForm;
use Digitalku\Core\Users\UsersTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function confirmedNow(): array
{
    return ['auth.password_confirmed_at' => time()];
}

it('applies the impersonation rules', function () {
    $super = makeSuperAdmin();
    $admin = makeUser(roles: ['admin']);
    $other = makeUser(roles: ['admin']);
    $user = makeUser(roles: ['user']);
    $inactive = makeUser(['is_active' => false], ['user']);

    expect(Impersonation::canImpersonate($super, $user))->toBeTrue()
        ->and(Impersonation::canImpersonate($super, $admin))->toBeTrue()
        ->and(Impersonation::canImpersonate($super, makeSuperAdmin()))->toBeFalse()
        ->and(Impersonation::canImpersonate($super, $super))->toBeFalse()
        ->and(Impersonation::canImpersonate($super, $inactive))->toBeFalse()
        ->and(Impersonation::canImpersonate($admin, $user))->toBeTrue()
        ->and(Impersonation::canImpersonate($admin, $other))->toBeFalse()
        ->and(Impersonation::canImpersonate($user, makeUser()))->toBeFalse();
});

it('needs a recent password confirmation to start', function () {
    $this->actingAs(makeSuperAdmin());
    $target = makeUser(roles: ['user']);

    Livewire::test(UsersTable::class)->call('runAction', 'impersonate', $target->id)->assertRedirect(route('dk.password.confirm'));
    expect(Impersonation::active())->toBeFalse();
});

it('logs in as the user, audits, shows the banner and goes back', function () {
    $super = makeSuperAdmin(['name' => 'Bos']);
    $target = makeUser(['name' => 'Budi'], ['user']);
    $this->actingAs($super)->withSession(confirmedNow());

    Livewire::test(UsersTable::class)->call('runAction', 'impersonate', $target->id)->assertRedirect(route('dk.admin.dashboard'));

    expect(auth()->id())->toBe($target->id)
        ->and(Impersonation::impersonatorId())->toBe($super->id)
        ->and(DB::table('dk_user_devices')->where('user_id', $target->id)->exists())->toBeFalse();

    $this->get(route('dk.admin.dashboard'))->assertOk()
        ->assertSee(__('dk::impersonate.banner', ['name' => 'Budi']))
        ->assertSee(__('dk::impersonate.stop'))
        ->assertDontSee(__('dk::auth.two_factor.banner'));

    app('session')->start(); // as during a request
    $target->forceFill(['name' => 'Budi S'])->save();
    $entry = AuditEntry::query()->where('subject_id', $target->id)->where('event', 'updated')->latest('id')->first();
    expect($entry?->causer_id)->toBe($target->id)->and($entry?->impersonator_id)->toBe($super->id);

    $this->post(route('dk.admin.impersonate.stop'))->assertRedirect(route('dk.admin.users.index'));
    expect(auth()->id())->toBe($super->id)->and(Impersonation::active())->toBeFalse();
    expect(AuditEntry::query()->whereIn('event', ['auth.impersonate_started', 'auth.impersonate_stopped'])->count())->toBe(2);
});

it('blocks sensitive actions while impersonating', function () {
    $super = makeSuperAdmin();
    $target = makeUser(['email' => 'budi@example.test'], ['admin']);
    $this->actingAs($super)->withSession(confirmedNow());
    Impersonation::start($super, $target);

    $this->get(route('dk.admin.profile.security'))->assertRedirect(route('dk.admin.dashboard'));
    $this->get(route('dk.2fa.setup'))->assertRedirect(route('dk.admin.dashboard'));
    $this->get(route('dk.admin.roles.index'))->assertRedirect(route('dk.admin.dashboard'));
    $this->get(route('dk.password.confirm'))->assertRedirect(route('dk.admin.dashboard'));
    $this->get(route('dk.admin.users.index'))->assertOk(); // admin without 2FA is not sent to 2FA setup
    Livewire::test(RoleForm::class)->set('data.name', 'X')->call('submit')->assertForbidden();

    expect(Impersonation::canImpersonate($target, makeUser(roles: ['user'])))->toBeFalse();

    Livewire::test(ProfileForm::class)->set('data.email', 'evil@example.test')->call('submit');
    expect($target->fresh()->email)->toBe('budi@example.test');
});

it('ends after 30 minutes', function () {
    $super = makeSuperAdmin();
    $target = makeUser(roles: ['user']);
    $this->actingAs($super);
    Impersonation::start($super, $target);

    $this->travel(Impersonation::MINUTES + 1)->minutes();
    $this->get(route('dk.admin.dashboard'))->assertRedirect(route('dk.admin.users.index'));
    expect(auth()->id())->toBe($super->id)
        ->and(AuditEntry::query()->where('event', 'auth.impersonate_stopped')->value('properties')['expired'] ?? null)->toBeTrue();
});
