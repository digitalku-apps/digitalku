<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Auth;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Authenticator;
use Digitalku\Core\Auth\LoginThrottle;
use Digitalku\Core\Auth\TwoFactor\EmailOtp;
use Digitalku\Core\Auth\TwoFactor\RecoveryCodes;
use Digitalku\Core\Auth\TwoFactor\Totp;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeController
{
    public function create(Request $request, Authenticator $authenticator, EmailOtp $otp, Factory $views): View|RedirectResponse
    {
        $user = $authenticator->pendingUser($request);
        if ($user === null) {
            return redirect()->route('dk.login');
        }

        return $views->make('dk::auth.two-factor-challenge', [
            'method' => $user->getAttribute('two_factor_method'),
            'resendIn' => $otp->availableIn($user),
        ]);
    }

    public function store(
        Request $request,
        Authenticator $authenticator,
        LoginThrottle $throttle,
        Totp $totp,
        EmailOtp $otp,
        RecoveryCodes $recovery,
    ): RedirectResponse {
        $user = $authenticator->pendingUser($request);
        if ($user === null) {
            return redirect()->route('dk.login');
        }

        $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:30'],
        ]);

        $username = (string) $user->getAttribute('username');
        $throttleKey = $username.'|2fa';
        $ip = (string) $request->ip();

        if ($throttle->tooManyAttempts($throttleKey, $ip)) {
            throw ValidationException::withMessages([
                'code' => __('dk::auth.throttled', ['seconds' => $throttle->availableIn($throttleKey, $ip)]),
            ]);
        }

        $code = (string) $request->input('code');
        $recoveryCode = (string) $request->input('recovery_code');

        $valid = match (true) {
            $recoveryCode !== '' => $recovery->consume($user, $recoveryCode),
            $user->getAttribute('two_factor_method') === 'totp' => $totp->verify((string) $user->getAttribute('two_factor_secret'), $code),
            default => $otp->verify($user, $code),
        };

        if (! $valid) {
            $throttle->hit($throttleKey, $ip);
            Audit::record('auth.2fa_failed', subject: $user, causer: $user);

            throw ValidationException::withMessages([
                $recoveryCode !== '' ? 'recovery_code' : 'code' => __('dk::auth.two_factor.invalid'),
            ]);
        }

        $throttle->clear($throttleKey, $ip);
        $authenticator->login($request, $user, $authenticator->pendingRemember($request));

        return redirect()->intended(route('dk.admin.dashboard'));
    }

    public function resend(Request $request, Authenticator $authenticator, EmailOtp $otp): RedirectResponse
    {
        $user = $authenticator->pendingUser($request);
        if ($user === null) {
            return redirect()->route('dk.login');
        }

        return $otp->send($user)
            ? back()->with('status', __('dk::auth.two_factor.email_sent'))
            : back()->withErrors(['code' => __('dk::auth.two_factor.resend_wait', ['seconds' => $otp->availableIn($user)])]);
    }
}
