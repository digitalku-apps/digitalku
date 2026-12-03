<?php

use Digitalku\Core\Auth\Devices;
use Digitalku\Core\Auth\Notifications\NewDeviceLogin;
use Digitalku\Core\Auth\UserAgent;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

const CHROME_MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';
const SAFARI_IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';

function confirmed(): array
{
    return ['auth.password_confirmed_at' => time()];
}

it('says reset is unavailable without SMTP', function () {
    $this->get(route('dk.password.request'))->assertOk()->assertSee(__('dk::auth.reset.unavailable'));
    $this->post(route('dk.password.email'), ['username' => 'x'])->assertNotFound();
});

it('resets a password by email link', function () {
    Notification::fake();
    settings()->set('email.smtp.host', 'smtp.example.test');
    $user = makeUser(['username' => 'budi']);

    $this->post(route('dk.password.email'), ['username' => 'budi'])->assertSessionHas('status', __('dk::auth.reset.sent'));

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token, $user) {
        $token = $n->token;

        return str_contains($n->toMail($user)->actionUrl, 'username=budi');
    });

    $this->post(route('dk.password.update'), ['token' => 'bad', 'username' => 'budi', 'password' => 'NewSecret99', 'password_confirmation' => 'NewSecret99'])
        ->assertSessionHasErrors(['username' => __('dk::auth.reset.invalid')]);

    $this->post(route('dk.password.update'), ['token' => $token, 'username' => 'budi', 'password' => 'NewSecret99', 'password_confirmation' => 'NewSecret99'])
        ->assertRedirect(route('dk.login'));

    $this->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'NewSecret99']);
    $this->assertAuthenticatedAs($user);
});

it('gives the same answer for unknown users and users without email', function () {
    Notification::fake();
    settings()->set('email.smtp.host', 'smtp.example.test');
    makeUser(['username' => 'noemail', 'email' => null]);

    $this->post(route('dk.password.email'), ['username' => 'noemail'])->assertSessionHas('status', __('dk::auth.reset.sent'));
    $this->post(route('dk.password.email'), ['username' => 'ghost'])->assertSessionHas('status', __('dk::auth.reset.sent'));
    Notification::assertNothingSent();
});

it('records devices and notifies on a new one', function () {
    Notification::fake();
    settings()->set('email.smtp.host', 'smtp.example.test');
    $user = makeUser(['username' => 'budi']);
    $login = fn (string $agent, string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeader('User-Agent', $agent)
        ->post(route('dk.login.store'), ['username' => 'budi', 'password' => 'Secret123']);

    $login(CHROME_MAC, '10.0.0.5');
    auth()->logout();
    $login(CHROME_MAC, '10.0.0.9'); // same /24 → same device
    auth()->logout();
    Notification::assertNothingSent();

    $login(SAFARI_IPHONE, '10.0.0.9');
    Notification::assertSentTo($user, NewDeviceLogin::class, fn (NewDeviceLogin $n, array $channels) => $n->device === 'Safari · iOS' && $channels === ['database', 'mail']);
    expect(DB::table('dk_user_devices')->where('user_id', $user->id)->count())->toBe(2);
});

it('parses user agents and subnets', function () {
    expect(UserAgent::parse(CHROME_MAC)->label())->toBe('Chrome · macOS')
        ->and(UserAgent::parse(SAFARI_IPHONE)->mobile)->toBeTrue()
        ->and(Devices::subnet('192.168.1.77'))->toBe('192.168.1.0')
        ->and(Devices::subnet('2001:db8:1:2:3:4:5:6'))->toBe('2001:db8:1:2::');
});

it('protects the security page with password confirmation', function () {
    $this->actingAs(makeUser())->get(route('dk.admin.profile.security'))->assertRedirect(route('dk.password.confirm'));
    $this->get('/admin/profile')->assertOk()->assertSee(__('dk::users.profile.personal'));
});

it('shows the security page', function () {
    config(['session.driver' => 'database']);
    $user = makeUser();
    DB::table('sessions')->insert(['id' => 'other', 'user_id' => $user->id, 'ip_address' => '10.1.1.1', 'user_agent' => SAFARI_IPHONE, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($user)->withSession(confirmed())->get(route('dk.admin.profile.security'))
        ->assertOk()
        ->assertSee(__('dk::auth.profile.change_password'))
        ->assertSee('Safari · iOS')
        ->assertSee(__('dk::auth.two_factor.enable'));
});

it('changes the password and ends other sessions', function () {
    config(['session.driver' => 'database']);
    $user = makeUser();
    DB::table('sessions')->insert(['id' => 'other', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    $this->actingAs($user)->withSession(confirmed());

    $this->put(route('dk.admin.profile.security.password'), ['current_password' => 'wrong', 'password' => 'NewSecret99', 'password_confirmation' => 'NewSecret99'])
        ->assertSessionHasErrors('current_password');
    $this->put(route('dk.admin.profile.security.password'), ['current_password' => 'Secret123', 'password' => 'weak', 'password_confirmation' => 'weak'])
        ->assertSessionHasErrors('password');

    $this->put(route('dk.admin.profile.security.password'), ['current_password' => 'Secret123', 'password' => 'NewSecret99', 'password_confirmation' => 'NewSecret99'])
        ->assertSessionHas('status');

    expect(password_verify('NewSecret99', $user->fresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'other')->exists())->toBeFalse();
});

it('regenerates recovery codes and disables optional 2FA', function () {
    $user = makeUser();
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');
    $this->actingAs($user)->withSession(confirmed());

    $this->post(route('dk.admin.profile.security.recovery-codes'))->assertRedirect(route('dk.2fa.recovery-codes'));
    expect($user->fresh()->two_factor_recovery_codes)->toHaveCount(8)->not->toContain('aaaaa-bbbbb');

    $this->delete(route('dk.admin.profile.security.two-factor.disable'))->assertSessionHas('status');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('does not let required users disable 2FA', function () {
    settings()->set('security.two_factor.required_roles', ['super-admin']);
    $user = makeSuperAdmin();

    $this->actingAs($user)->withSession(confirmed())
        ->delete(route('dk.admin.profile.security.two-factor.disable'))
        ->assertSessionHasErrors('two_factor');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();
});

it('returns POST actions to the previous page after confirming', function () {
    $this->actingAs(makeUser())
        ->from('/admin/profile/security')
        ->delete(route('dk.admin.profile.security.sessions.destroy'))
        ->assertRedirect(route('dk.password.confirm'));

    expect(session('url.intended'))->toEndWith('/admin/profile/security');
});

it('makes users with a generated password choose a new one first', function () {
    $user = makeUser(['password_change_required' => true]);

    $this->actingAs($user)->get(route('dk.admin.dashboard'))->assertRedirect(route('dk.password.change'));
    $this->actingAs($user)->getJson(route('dk.admin.dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('dk.password.change'))->assertOk()->assertSee(__('dk::auth.change_password.title'));

    $this->actingAs($user)->post(route('dk.password.change.store'), ['current_password' => 'salah', 'password' => 'NewSecret456', 'password_confirmation' => 'NewSecret456'])
        ->assertSessionHasErrors('current_password');
    $this->actingAs($user)->post(route('dk.password.change.store'), ['current_password' => 'Secret123', 'password' => 'NewSecret456', 'password_confirmation' => 'NewSecret456'])
        ->assertRedirect(route('dk.admin.dashboard'));

    expect($user->fresh()->password_change_required)->toBeFalse()
        ->and(Hash::check('NewSecret456', $user->fresh()->password))->toBeTrue();
    $this->actingAs($user->fresh())->get(route('dk.password.change'))->assertRedirect(route('dk.admin.dashboard'));
});
