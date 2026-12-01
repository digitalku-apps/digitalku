<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Auth;

use Digitalku\Core\Auth\Mail;
use Digitalku\Core\Auth\TwoFactor\EmailOtp;
use Digitalku\Core\Auth\TwoFactor\RecoveryCodes;
use Digitalku\Core\Auth\TwoFactor\Totp;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Full-page 2FA setup: choose a method, confirm a code, show recovery codes. */
class TwoFactorSetupController
{
    private const SECRET_KEY = 'dk.2fa.setup.secret';

    private const EMAIL_KEY = 'dk.2fa.setup.email';

    public function show(Request $request, Totp $totp, Factory $views): View|RedirectResponse
    {
        $user = $this->user($request);
        if (method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled()) {
            return redirect()->route('dk.admin.dashboard');
        }

        $methods = $this->availableMethods($user);
        $method = in_array($request->query('method'), $methods, true) ? $request->query('method') : null;
        $data = ['methods' => $methods, 'method' => $method, 'required' => $this->isRequired($user), 'mailConfigured' => Mail::isConfigured()];

        if ($method === 'totp') {
            $secret = $request->session()->get(self::SECRET_KEY) ?: $totp->generateSecret();
            $request->session()->put(self::SECRET_KEY, $secret);
            $issuer = (string) setting('general.identity.name', config('app.name'));
            $account = (string) ($user->getAttribute('email') ?: $user->getAttribute('username'));

            $data += ['secret' => $secret, 'qr' => $totp->qrSvg($issuer, $account, $secret)];
        }

        if ($method === 'email') {
            $data['pendingEmail'] = $request->session()->get(self::EMAIL_KEY);
        }

        return $views->make('dk::auth.two-factor-setup', $data);
    }

    public function confirmTotp(Request $request, Totp $totp, RecoveryCodes $recovery): RedirectResponse
    {
        $user = $this->user($request);
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = (string) $request->session()->get(self::SECRET_KEY);

        if ($secret === '' || ! $totp->verify($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('dk::auth.two_factor.invalid')]);
        }

        $request->session()->forget(self::SECRET_KEY);

        return $this->finish($request, $user, 'totp', $recovery, $secret);
    }

    public function sendEmail(Request $request, EmailOtp $otp): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless(in_array('email', $this->availableMethods($user), true), 403);

        $email = (string) $user->getAttribute('email');
        if (! $otp->send($user, $email)) {
            throw ValidationException::withMessages(['code' => __('dk::auth.two_factor.resend_wait', ['seconds' => $otp->availableIn($user)])]);
        }

        $request->session()->put(self::EMAIL_KEY, $email);

        return redirect()->route('dk.2fa.setup', ['method' => 'email'])->with('status', __('dk::auth.two_factor.email_sent'));
    }

    public function confirmEmail(Request $request, EmailOtp $otp, RecoveryCodes $recovery): RedirectResponse
    {
        $user = $this->user($request);
        $request->validate(['code' => ['required', 'string', 'max:10']]);

        if (! $otp->verify($user, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('dk::auth.two_factor.invalid')]);
        }

        // Receiving the code proves the address works.
        if ($user->getAttribute('email_verified_at') === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        $request->session()->forget(self::EMAIL_KEY);

        return $this->finish($request, $user, 'email', $recovery);
    }

    public function recoveryCodes(Request $request, Factory $views): View|RedirectResponse
    {
        $codes = $request->session()->get('dk.2fa.recovery_codes');
        if (! is_array($codes)) {
            return redirect()->route('dk.admin.dashboard');
        }

        return $views->make('dk::auth.recovery-codes', ['codes' => $codes]);
    }

    public function hideBanner(Request $request): RedirectResponse
    {
        $request->session()->put('dk.2fa.banner_hidden', true);

        return back();
    }

    private function finish(Request $request, Model $user, string $method, RecoveryCodes $recovery, ?string $secret = null): RedirectResponse
    {
        $codes = $recovery->generate();

        if (method_exists($user, 'enableTwoFactor')) {
            $user->enableTwoFactor($method, $codes, $secret);
        }

        return redirect()->route('dk.2fa.recovery-codes')
            ->with('dk.2fa.recovery_codes', $codes)
            ->with('status', __('dk::auth.two_factor.enabled'));
    }

    /** @return list<string> */
    private function availableMethods(Model $user): array
    {
        $allowed = (array) setting('security.two_factor.methods', ['totp', 'email']);
        $methods = [];

        if (in_array('totp', $allowed, true)) {
            $methods[] = 'totp';
        }
        if (in_array('email', $allowed, true) && filled($user->getAttribute('email')) && Mail::isConfigured()) {
            $methods[] = 'email';
        }

        return $methods === [] ? ['totp'] : $methods; // never lock users out of setup
    }

    private function isRequired(Model $user): bool
    {
        return method_exists($user, 'requiresTwoFactor') && $user->requiresTwoFactor();
    }

    private function user(Request $request): Model
    {
        $user = $request->user();
        abort_unless($user instanceof Model, 403);

        return $user;
    }
}
