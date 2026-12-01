<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Auth;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Authenticator;
use Digitalku\Core\Auth\LoginThrottle;
use Digitalku\Core\Auth\TwoFactor\EmailOtp;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoginController
{
    public function create(Factory $views): View
    {
        return $views->make('dk::auth.login');
    }

    public function store(Request $request, Authenticator $authenticator, LoginThrottle $throttle, EmailOtp $otp): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);
        $ip = (string) $request->ip();

        if ($throttle->tooManyAttempts($data['username'], $ip)) {
            throw ValidationException::withMessages([
                'username' => __('dk::auth.throttled', ['seconds' => $throttle->availableIn($data['username'], $ip)]),
            ]);
        }

        $user = $authenticator->validate($data['username'], $data['password']);

        if ($user === null) {
            $throttle->hit($data['username'], $ip);
            Audit::record('auth.failed', properties: ['username' => mb_substr((string) $data['username'], 0, 100)]);

            throw ValidationException::withMessages(['username' => __('dk::auth.failed')]);
        }

        if (method_exists($user, 'isActive') && ! $user->isActive()) {
            Audit::record('auth.inactive', subject: $user, causer: $user);
            throw ValidationException::withMessages(['username' => __('dk::auth.inactive')]);
        }

        $throttle->clear($data['username'], $ip);
        $remember = $request->boolean('remember');

        if (method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled()) {
            $authenticator->startChallenge($request, $user, $remember);

            if ($user->getAttribute('two_factor_method') === 'email') {
                $otp->send($user);
            }

            return redirect()->route('dk.2fa.challenge');
        }

        $authenticator->login($request, $user, $remember);

        return redirect()->intended(route('dk.admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        auth()->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dk.login');
    }
}
