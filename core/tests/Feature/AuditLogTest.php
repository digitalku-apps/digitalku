<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Audit\AuditDetail;
use Digitalku\Core\Audit\AuditEntry;
use Digitalku\Core\Audit\AuditTable;
use Digitalku\Core\Audit\Sensitive;
use Digitalku\Core\Users\UserForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function entries(string $event): Collection
{
    return AuditEntry::query()->where('event', $event)->get();
}

it('logs model changes without sensitive values', function () {
    $user = makeUser(['name' => 'Budi']);
    $user->update(['name' => 'Budi S', 'password' => 'Rahasia999']);

    $created = entries('created')->first();
    $updated = entries('updated')->first();

    expect($created->log_name)->toBe('core')
        ->and($created->attribute_changes['attributes']['password'])->toBe(Sensitive::MASK)
        ->and($updated->diff())->toHaveKey('name')
        ->and($updated->diff()['name'])->toBe(['old' => 'Budi', 'new' => 'Budi S'])
        ->and($updated->diff()['password']['new'])->toBe(Sensitive::MASK)
        ->and(json_encode($updated->attribute_changes))->not->toContain('Rahasia999');
});

it('masks nested sensitive keys and keeps empty values visible', function () {
    expect(Sensitive::mask(['smtp' => ['password' => 'x', 'host' => 'h'], 'api_token' => null]))
        ->toBe(['smtp' => ['password' => Sensitive::MASK, 'host' => 'h'], 'api_token' => null]);
});

it('records sign-in, failed sign-in and sign-out with request context', function () {
    makeUser(['username' => 'budi']);

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'salah'], ['HTTP_USER_AGENT' => 'TestAgent/1.0']);
    $failed = entries('auth.failed')->first();
    expect($failed->properties['username'])->toBe('budi')->and($failed->ip)->toBe('127.0.0.1')->and($failed->user_agent)->toBe('TestAgent/1.0')
        ->and($failed->properties->toArray())->not->toHaveKey('password');

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123']);
    expect(entries('auth.login'))->toHaveCount(1)->and(entries('auth.login')->first()->causer->username)->toBe('budi');

    $this->post(route('dk.logout'));
    expect(entries('auth.logout'))->toHaveCount(1);
});

it('records 2FA, settings and role changes', function () {
    $admin = makeSuperAdmin();
    $this->actingAs($admin);
    expect(entries('auth.2fa_enabled'))->toHaveCount(1);

    settings()->set('general.identity.name', 'Kampus A');
    settings()->set('general.identity.name', 'Kampus A'); // unchanged → not logged
    settings()->set('email.smtp.password', 'smtp-secret');

    $changes = entries('settings.updated');
    expect($changes)->toHaveCount(2)
        ->and($changes[0]->diff()['general.identity.name']['new'])->toBe('Kampus A')
        ->and($changes[1]->diff()['email.smtp.password']['new'])->toBe(Sensitive::MASK);

    $user = makeUser();
    Livewire::test(UserForm::class)->call('open', ['id' => $user->id])
        ->set('data.roles', [PermissionRegistry::ADMIN])->call('submit')->assertHasNoErrors();

    $roles = entries('access.roles_changed')->first();
    expect($roles->causer_id)->toBe($admin->id)
        ->and($roles->diff()['roles'])->toBe(['old' => [], 'new' => [PermissionRegistry::ADMIN]]);
});

it('stores entries as append-only', function () {
    Audit::record('custom.thing', 'payment', properties: ['amount' => 5]);
    $entry = AuditEntry::query()->firstOrFail();

    expect($entry->log_name)->toBe('payment')->and($entry->eventLabel())->toBe('Custom Thing')
        ->and(fn () => $entry->update(['description' => 'x']))->toThrow(LogicException::class);
});

it('names logs after the module namespace', function () {
    expect(Audit::logNameFor('Digitalku\\Modules\\Payment\\Models\\Invoice'))->toBe('payment')
        ->and(Audit::logNameFor('App\\Models\\User'))->toBe('app')
        ->and(Audit::logNameFor('Digitalku\\Core\\Tests\\Fixtures\\User'))->toBe('core');
});

it('shows the audit page only to permitted users and filters entries', function () {
    Audit::record('module.enabled', properties: ['module' => 'feeder']);
    Audit::record('custom.thing', 'payment');

    $admin = makeUser([], [PermissionRegistry::ADMIN]);
    $admin->enableTwoFactor('totp', ['x'], 'JBSWY3DPEHPK3PXP');
    $this->actingAs($admin)->get('/admin/audit')->assertOk()->assertSee(__('dk::audit.events.module_enabled'));
    $this->actingAs(makeUser())->get('/admin/audit')->assertForbidden();

    $this->actingAs($admin);
    Livewire::test(AuditTable::class)
        ->assertViewHas('rows', fn ($rows) => $rows->total() === AuditEntry::query()->count())
        ->set('filters.log_name', 'payment')->assertViewHas('rows', fn ($rows) => $rows->total() === 1 && $rows->first()->event === 'custom.thing')
        ->set('filters', ['until' => now()->subDay()->toDateString()])->assertSee(__('dk::audit.empty'));
});

it('shows the diff in the detail drawer', function () {
    $user = makeUser(['name' => 'Lama']);
    $user->update(['name' => 'Baru']);
    $this->actingAs(makeSuperAdmin());

    Livewire::test(AuditDetail::class)->call('open', ['id' => entries('updated')->first()->id])
        ->assertSee('Lama')->assertSee('Baru')->assertSee('data-field="name"', false);
});

it('exports the filtered rows as CSV', function () {
    Audit::record('module.enabled', properties: ['module' => 'feeder']);
    $this->actingAs(makeSuperAdmin());

    $response = Livewire::test(AuditTable::class)->call('export');
    $response->assertFileDownloaded();
    expect(entries('audit.exported'))->toHaveCount(1);

    $user = makeUser([], [PermissionRegistry::USER]);
    $this->actingAs($user);
    Livewire::test(AuditTable::class)->call('export')->assertForbidden();
});

it('prunes entries older than the retention period', function () {
    Audit::record('old.one');
    AuditEntry::query()->toBase()->update(['created_at' => now()->subDays(400)]);
    Audit::record('new.one');

    $this->artisan('dk:audit:prune')->assertSuccessful();
    expect(AuditEntry::query()->pluck('event')->all())->toBe(['new.one']);

    settings()->set('system.retention.audit_days', 0);
    AuditEntry::query()->toBase()->update(['created_at' => now()->subDays(4000)]);
    $this->artisan('dk:audit:prune')->assertSuccessful();
    expect(AuditEntry::query()->count())->toBeGreaterThan(0);
});
