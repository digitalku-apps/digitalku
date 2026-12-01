<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\AuditEntry;
use Digitalku\Core\Logs\LogFiles;
use Digitalku\Core\Logs\LogViewer;
use Digitalku\Core\Settings\Page\SettingsCard;
use Digitalku\Core\System\RemoteStorage;
use Digitalku\Core\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    File::ensureDirectoryExists(storage_path('logs'));
    File::put(storage_path('logs/test-app.log'), implode("\n", [
        '[2026-11-30 08:00:00] local.INFO: Old info',
        '[2026-12-01 09:15:00] local.ERROR: Payment failed {"user":5,"password":"hunter2","api_key":"abc123"}',
        '#0 /app/Foo.php(12): bar()',
        '#1 {main}',
        '[2026-12-01 10:00:00] production.WARNING: Token used Authorization: Bearer eyJhbGciOi.secret.value',
    ])."\n");
    touch(storage_path('logs/test-app.log'));
});

afterEach(function () {
    File::delete(glob(storage_path('logs/test-*.log')) ?: []);
});

function toolsAdmin(): User
{
    $user = makeUser([], [PermissionRegistry::ADMIN]);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

it('parses log entries newest first and masks secrets', function () {
    $entries = LogFiles::default()->entries('test-app.log')['entries'];

    expect($entries)->toHaveCount(3)
        ->and($entries[0]['level'])->toBe('warning')
        ->and($entries[0]['message'])->toContain('Bearer ********')->not->toContain('eyJhbGciOi')
        ->and($entries[1]['message'])->toContain('"password":"********"')->toContain('"api_key":"********"')->not->toContain('hunter2')
        ->and($entries[1]['details'])->toContain('#0 /app/Foo.php')
        ->and(LogFiles::default()->path('../.env'))->toBeNull()
        ->and(LogFiles::default()->path('test-app.log'))->not->toBeNull();
});

it('shows logs to super admins only, with filters', function () {
    $this->actingAs(toolsAdmin())->get(route('dk.admin.logs.index'))->assertForbidden();

    $this->actingAs(makeSuperAdmin());
    $this->get(route('dk.admin.logs.index', ['file' => 'test-app.log']))->assertOk()->assertSee('Payment failed')->assertDontSee('hunter2');

    Livewire::test(LogViewer::class)->set('file', 'test-app.log')
        ->set('level', 'error')->assertSee('Payment failed')->assertDontSee('Old info')
        ->set('level', '')->set('date', '2026-11-30')->assertSee('Old info')->assertDontSee('Payment failed')
        ->set('date', '')->set('search', 'token')->assertSee('Token used')->assertDontSee('Old info');
});

it('downloads and deletes log files', function () {
    $this->actingAs(makeSuperAdmin());

    $this->get(route('dk.admin.logs.download', 'test-app.log'))->assertOk()->assertDownload('test-app.log');
    $this->get(route('dk.admin.logs.download', 'nope.log'))->assertNotFound();

    Livewire::test(LogViewer::class)->set('file', 'test-app.log')->call('deleteFile')->assertDispatched('dk-toast');
    expect(file_exists(storage_path('logs/test-app.log')))->toBeFalse()
        ->and(AuditEntry::query()->where('event', 'logs.deleted')->exists())->toBeTrue();
});

it('prunes old log files', function () {
    File::put(storage_path('logs/test-old.log'), 'x');
    touch(storage_path('logs/test-old.log'), now()->subDays(30)->getTimestamp());

    $this->artisan('dk:logs:prune --days=14')->assertSuccessful();

    expect(file_exists(storage_path('logs/test-old.log')))->toBeFalse()
        ->and(file_exists(storage_path('logs/test-app.log')))->toBeTrue();
});

it('configures the remote disk from settings', function () {
    expect(RemoteStorage::configured())->toBeFalse()
        ->and(RemoteStorage::diskOptions())->toHaveKeys(['local'])->not->toHaveKey('dk-remote')
        ->and(RemoteStorage::test())->toBe(__('dk::storage.not_configured'));

    settings()->setMany(['storage.remote.driver' => 'r2', 'storage.remote.bucket' => 'kampus', 'storage.remote.key' => 'k',
        'storage.remote.secret' => 's', 'storage.remote.endpoint' => 'https://acc.r2.cloudflarestorage.com', 'storage.remote.prefix' => '/backup/']);

    $config = RemoteStorage::config();
    expect($config)->toMatchArray(['driver' => 's3', 'bucket' => 'kampus', 'region' => 'auto', 'root' => 'backup', 'use_path_style_endpoint' => false])
        ->and(RemoteStorage::diskOptions())->toHaveKey('dk-remote');

    RemoteStorage::register();
    expect(config('filesystems.disks.dk-remote.bucket'))->toBe('kampus');
});

it('tests the remote disk from the storage card', function () {
    $this->actingAs(makeSuperAdmin())->withSession(['auth.password_confirmed_at' => time()]);

    Livewire::test(SettingsCard::class, ['category' => 'storage', 'card' => 'remote'])
        ->call('runAction', 'test')->assertDispatched('dk-toast', type: 'danger')
        ->set('data.driver', 's3_compatible')->set('data.bucket', 'b')->set('data.endpoint', 'not a url')
        ->call('submit')->assertHasErrors('data.endpoint');
});

it('shows the about page', function () {
    $this->actingAs(makeUser())->get(route('dk.admin.about'))
        ->assertOk()->assertSee('AGPL')->assertDontSee('laravel/framework');

    $this->actingAs(toolsAdmin())->get(route('dk.admin.about'))
        ->assertOk()->assertSee('laravel/framework')->assertSee(PHP_VERSION);
});
