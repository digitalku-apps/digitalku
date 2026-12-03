<?php

use Digitalku\Core\Auth\Notifications\EmailOtpCode;
use Digitalku\Core\Auth\PasswordRules;
use Digitalku\Core\UI\Banner;
use Digitalku\Core\UI\BannerRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

function emailOtpCode(): string
{
    $code = null;
    Notification::assertSentOnDemand(EmailOtpCode::class, function (EmailOtpCode $n) use (&$code) {
        $code = $n->code;

        return true;
    });

    return (string) $code;
}

it('redirects guests from admin to the login page', function () {
    $this->get('/admin')->assertRedirect(route('dk.login'));
    $this->get(route('dk.login'))->assertOk()->assertSee(__('dk::auth.login.title'))->assertSee('Powered by', false);
});

it('logs in with username and password', function () {
    $user = makeUser(['username' => 'budi']);

    $this->post(route('dk.login.store'), ['username' => 'BUDI', 'password' => 'Secret123'])
        ->assertRedirect(route('dk.admin.dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('rejects wrong passwords and locks out after too many attempts', function () {
    makeUser(['username' => 'budi']);
    settings()->set('security.login.max_attempts', 3);

    foreach (range(1, 3) as $_) {
        $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'wrong'])
            ->assertSessionHasErrors(['username' => __('dk::auth.failed')]);
    }

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();

    $this->artisan('dk:user:unlock', ['username' => 'budi'])->assertSuccessful();
    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123']);
    $this->assertAuthenticated();
});

it('rejects inactive accounts', function () {
    makeUser(['username' => 'budi', 'is_active' => false]);

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123'])
        ->assertSessionHasErrors(['username' => __('dk::auth.inactive')]);
    $this->assertGuest();
});

it('asks for a TOTP code when 2FA is on', function () {
    $secret = app(Google2FA::class)->generateSecretKey(32);
    $user = makeUser(['username' => 'budi']);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], $secret);

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123'])
        ->assertRedirect(route('dk.2fa.challenge'));
    $this->assertGuest();
    $this->get(route('dk.2fa.challenge'))->assertOk()->assertSee(__('dk::auth.two_factor.challenge_totp'));

    $this->post(route('dk.2fa.challenge.store'), ['code' => '000000'])->assertSessionHasErrors('code');

    $this->post(route('dk.2fa.challenge.store'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertRedirect(route('dk.admin.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('accepts a recovery code only once', function () {
    $user = makeUser(['username' => 'budi']);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb', 'ccccc-ddddd'], 'JBSWY3DPEHPK3PXP');

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123']);
    $this->post(route('dk.2fa.challenge.store'), ['recovery_code' => 'AAAAA-BBBBB']);

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->two_factor_recovery_codes)->toBe(['ccccc-ddddd']);
});

it('sends and verifies email OTP codes', function () {
    Notification::fake();
    $user = makeUser(['username' => 'budi']);
    $user->enableTwoFactor('email', ['aaaaa-bbbbb']);

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123']);
    $code = emailOtpCode();

    // resend is throttled for 60 seconds
    $this->post(route('dk.2fa.challenge.resend'))->assertSessionHasErrors('code');

    $this->post(route('dk.2fa.challenge.store'), ['code' => $code])->assertRedirect(route('dk.admin.dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('burns the email code after five wrong attempts', function () {
    Notification::fake();
    $user = makeUser(['username' => 'budi']);
    $user->enableTwoFactor('email', ['aaaaa-bbbbb']);

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123']);
    $code = emailOtpCode();

    foreach (range(1, 5) as $_) {
        $this->post(route('dk.2fa.challenge.store'), ['code' => $code === '111111' ? '222222' : '111111']);
    }
    $this->artisan('dk:user:unlock', ['username' => 'budi|2fa']);

    $this->post(route('dk.2fa.challenge.store'), ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('does not require 2FA by default, not even for the Super Admin', function () {
    $this->actingAs(makeUser([], ['super-admin']))->get('/admin')->assertOk();
    $this->actingAs(makeUser([], ['admin']))->get('/admin')->assertOk();
});

it('forces users whose role requires 2FA to set it up', function () {
    settings()->set('security.two_factor.required_roles', ['admin']);
    $user = makeUser([], ['admin']);

    $this->actingAs($user)->get('/admin')->assertRedirect(route('dk.2fa.setup'));
    $this->get(route('dk.2fa.setup'))->assertOk()->assertSee(__('dk::auth.two_factor.required'));
});

it('sets up TOTP and shows recovery codes once', function () {
    $user = makeUser([], ['admin']);
    $this->actingAs($user)->get(route('dk.2fa.setup', ['method' => 'totp']))->assertOk()->assertSee('<svg', false);

    $secret = session('dk.2fa.setup.secret');
    $this->post(route('dk.2fa.setup.totp'), ['code' => app(Google2FA::class)->getCurrentOtp($secret)])
        ->assertRedirect(route('dk.2fa.recovery-codes'));

    $user->refresh();
    expect($user->hasTwoFactorEnabled())->toBeTrue()
        ->and($user->two_factor_method)->toBe('totp')
        ->and($user->two_factor_recovery_codes)->toHaveCount(8);

    $this->get(route('dk.2fa.recovery-codes'))->assertOk()->assertSee($user->two_factor_recovery_codes[0]);
    $this->get(route('dk.2fa.recovery-codes'))->assertRedirect(route('dk.admin.dashboard'));
    $this->get('/admin')->assertOk();
});

it('sets up email OTP and verifies the address', function () {
    Notification::fake();
    settings()->set('email.smtp.host', 'smtp.example.test');
    $user = makeUser();

    $this->actingAs($user)->get(route('dk.2fa.setup'))->assertSee(__('dk::auth.two_factor.method_email'));
    $this->post(route('dk.2fa.setup.email'))->assertRedirect(route('dk.2fa.setup', ['method' => 'email']));
    $this->post(route('dk.2fa.setup.email.confirm'), ['code' => emailOtpCode()])->assertRedirect(route('dk.2fa.recovery-codes'));

    $user->refresh();
    expect($user->two_factor_method)->toBe('email')->and($user->email_verified_at)->not->toBeNull();
});

it('hides email OTP when SMTP is not configured', function () {
    $this->actingAs(makeUser())->get(route('dk.2fa.setup'))
        ->assertSee(__('dk::auth.two_factor.email_unavailable'))
        ->assertDontSee(route('dk.2fa.setup', ['method' => 'email']));
});

it('shows no banner while optional 2FA is off', function () {
    $this->actingAs(makeUser());

    expect(app(BannerRegistry::class)->active())->toBeEmpty();
});

it('hides a dismissible banner for the rest of the session', function () {
    app(BannerRegistry::class)->add('note', fn () => new Banner('Note', dismissUrl: BannerRegistry::dismissUrl('note')));
    $this->actingAs(makeUser())->get(route('dk.admin.dashboard'))->assertSee('Note')->assertSee(route('dk.banners.hide', 'note'), false);

    $this->post(route('dk.banners.hide', 'note'))->assertRedirect();
    expect(app(BannerRegistry::class)->active())->toBeEmpty();
    $this->get(route('dk.admin.dashboard'))->assertDontSee(route('dk.banners.hide', 'note'), false);
});

it('requires a recent password confirmation for sensitive routes', function () {
    Route::middleware(['web', 'auth', 'dk.password.confirm'])->get('/sensitive', fn () => 'ok');
    $this->actingAs(makeUser());

    $this->get('/sensitive')->assertRedirect(route('dk.password.confirm'));
    $this->post(route('dk.password.confirm.store'), ['password' => 'wrong'])->assertSessionHasErrors('password');
    $this->post(route('dk.password.confirm.store'), ['password' => 'Secret123'])->assertRedirect('/sensitive');
    $this->get('/sensitive')->assertOk();

    $this->travel(16)->minutes();
    $this->get('/sensitive')->assertRedirect(route('dk.password.confirm'));
});

it('logs out', function () {
    $this->actingAs(makeUser())->post(route('dk.logout'))->assertRedirect(route('dk.login'));
    $this->assertGuest();
});

it('builds password rules from settings', function () {
    $passes = fn (string $password) => Validator::make(['p' => $password], ['p' => [PasswordRules::make()]])->passes();

    expect($passes('Secret123'))->toBeTrue()
        ->and($passes('secret123'))->toBeFalse()
        ->and($passes('Secret'))->toBeFalse();

    settings()->set('security.password.require_symbol', true);
    expect($passes('Secret123'))->toBeFalse()->and($passes('Secret123!'))->toBeTrue();
});

it('resets 2FA and passwords from the CLI', function () {
    $user = makeSuperAdmin(['username' => 'root']);

    $this->artisan('dk:2fa:reset', ['username' => 'root'])->assertSuccessful();
    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();

    $this->artisan('dk:user:password', ['username' => 'root', '--password' => 'weak'])->assertFailed();
    $this->artisan('dk:user:password', ['username' => 'root', '--password' => 'NewSecret99'])->assertSuccessful();
    $this->post(route('dk.login.store'), ['username' => 'root', 'password' => 'NewSecret99']);
    $this->assertAuthenticatedAs($user);

    $this->artisan('dk:2fa:reset', ['username' => 'nobody'])->assertFailed();
});
