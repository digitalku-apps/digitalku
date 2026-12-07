<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Health\CoreChecks;
use Digitalku\Core\Health\HealthFailed;
use Digitalku\Core\Health\HealthPage;
use Digitalku\Core\Health\HealthRegistry;
use Digitalku\Core\Health\Result;
use Digitalku\Core\Health\Status;
use Digitalku\Core\Settings\Page\SettingsCard;
use Digitalku\Core\System\Scheduler;
use Digitalku\Core\Tests\Fixtures\User;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::middleware('web')->group(function () {
        Route::view('/', 'theme::pages.home');
    });
    Route::middleware('api')->get('/api/v1/ping', fn () => ['ok' => true]);
});

function systemAdmin(): User
{
    $user = makeUser([], [PermissionRegistry::ADMIN]);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

it('runs the health checks and remembers the results', function () {
    $health = app(HealthRegistry::class);
    $health->check('boom', 'server', 'Boom', fn () => throw new RuntimeException('kaput'))
        ->check('fine', 'server', 'Fine', fn () => Result::ok('yes'));

    $results = $health->run();

    expect($results['php']->status)->toBe(Status::Ok)
        ->and($results['boom']->status)->toBe(Status::Failed)
        ->and($results['boom']->message)->toContain('kaput')
        ->and($results['scheduler']->status)->toBe(Status::Failed)
        ->and($health->last()['fine']->message)->toBe('yes')
        ->and(HealthRegistry::overall($results))->toBe(Status::Failed)
        ->and($health->lastRunAt())->not->toBeNull();
});

it('shows the health page and widget', function () {
    $this->actingAs(makeUser())->get(route('dk.admin.health'))->assertForbidden();

    $this->actingAs(systemAdmin())->get(route('dk.admin.health'))
        ->assertOk()->assertSee(__('dk::health.checks.php'))->assertSee('data-check="smtp"', false);

    Livewire::test(HealthPage::class)->call('runChecks')->assertDispatched('dk-toast');
    $this->get(route('dk.admin.dashboard'))->assertSee(__('dk::health.overall.failed'));
});

it('notifies super admins when the daily check fails', function () {
    Notification::fake();
    $admin = makeSuperAdmin();
    makeUser();

    $this->artisan('dk:health:check --notify')->assertFailed();

    Notification::assertSentTo($admin, HealthFailed::class, fn (HealthFailed $n) => in_array(__('dk::health.checks.scheduler'), $n->checks, true));
    Notification::assertCount(1);
});

it('records scheduler runs and decides when to use the fallback', function () {
    $scheduler = app(Scheduler::class);
    expect($scheduler->last())->toBeNull()->and($scheduler->shouldRunFallback())->toBeTrue();

    event(new CommandStarting('schedule:run', new ArrayInput([]), new NullOutput));
    expect($scheduler->last()['via'])->toBe('cron')
        ->and($scheduler->cronActive())->toBeTrue()
        ->and($scheduler->shouldRunFallback())->toBeFalse();

    settings()->set(Scheduler::MODE, 'fallback');
    expect($scheduler->shouldRunFallback())->toBeTrue();

    settings()->set(Scheduler::MODE, 'cron');
    $this->travel(10)->minutes();
    expect($scheduler->shouldRunFallback())->toBeFalse();
    settings()->forget(Scheduler::MODE);
    expect($scheduler->shouldRunFallback())->toBeTrue();
});

it('runs the fallback at most once a minute', function () {
    $scheduler = app(Scheduler::class);

    expect($scheduler->runFallback())->toBeTrue()
        ->and($scheduler->last()['via'])->toBe('fallback')
        ->and($scheduler->runFallback())->toBeFalse();

    $this->travel(1)->minutes();
    expect($scheduler->runFallback())->toBeTrue();
});

it('shows the maintenance page to visitors only', function () {
    settings()->set('system.maintenance.enabled', true);
    settings()->set('system.maintenance.title', ['en' => 'Back soon', 'id' => 'Segera kembali']);
    settings()->set('system.maintenance.eta', now()->addHour()->toDateTimeString());

    $this->get('/')->assertStatus(503)->assertSee('Segera kembali')->assertHeader('Retry-After');
    $this->getJson('/api/v1/ping')->assertStatus(503);
    $this->get(route('dk.login'))->assertOk();

    settings()->set('system.maintenance.allowed_ips', "10.0.0.0/8\n192.168.1.5");
    $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])->get('/')->assertOk();

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    $this->actingAs(makeUser())->get('/')->assertStatus(503);
    $this->actingAs(systemAdmin())->get('/')->assertOk();
    $this->get(route('dk.admin.dashboard'))->assertSee(__('dk::system.maintenance.banner'));
});

it('saves translatable maintenance texts from the settings page', function () {
    $this->actingAs(makeSuperAdmin())->withSession(['auth.password_confirmed_at' => time()]);

    Livewire::test(SettingsCard::class, ['category' => 'system', 'card' => 'maintenance'])
        ->set('data.enabled', true)
        ->set('data.title.en', 'Upgrading')
        ->set('data.message.en', 'One hour.')
        ->set('data.eta', 'not a date')->call('submit')->assertHasErrors('data.eta')
        ->set('data.eta', '2030-01-01 10:00')->call('submit')->assertHasNoErrors();

    expect(setting('system.maintenance.title'))->toMatchArray(['en' => 'Upgrading']);
    auth()->logout();
    $this->get('/')->assertStatus(503)->assertSee('One hour.');
});

it('sends the first super admin sign-in to health', function () {
    $admin = makeUser([], [PermissionRegistry::SUPER_ADMIN]);
    $this->post(route('dk.login.store'), ['username' => $admin->username, 'password' => 'Secret123'])
        ->assertRedirect(route('dk.admin.health'));

    auth()->logout();
    $this->post(route('dk.login.store'), ['username' => $admin->username, 'password' => 'Secret123'])
        ->assertRedirect(route('dk.admin.dashboard'));
});

it('warns when public storage is not linked, and skips the check for a remote public disk', function () {
    $public = sys_get_temp_dir().'/dk-public-'.uniqid();
    mkdir($public);
    app()->usePublicPath($public);

    expect(CoreChecks::storageLink()->status)->toBe(Status::Warning);
    mkdir($public.'/storage');
    expect(CoreChecks::storageLink()->status)->toBe(Status::Ok);

    config(['filesystems.disks.public.driver' => 's3']);
    expect(CoreChecks::storageLink()->status)->toBe(Status::Skipped);
    rmdir($public.'/storage');
    rmdir($public);
});
