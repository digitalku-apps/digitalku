<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Profile;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Devices;
use Digitalku\Core\Auth\PasswordRules;
use Digitalku\Core\Auth\TwoFactor\RecoveryCodes;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Profile → Security: password, two-factor, sessions. Behind dk.password.confirm. */
class SecurityController
{
    public function show(Request $request, Devices $devices, Factory $views): View
    {
        $user = $this->user($request);

        return $views->make('dk::admin.profile.security', [
            'user' => $user,
            'twoFactorEnabled' => method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled(),
            'twoFactorRequired' => method_exists($user, 'requiresTwoFactor') && $user->requiresTwoFactor(),
            'recoveryLeft' => count((array) $user->getAttribute('two_factor_recovery_codes')),
            'sessions' => $devices->sessions($user, $request->session()->getId()),
            'devices' => $devices->known($user),
            'databaseSessions' => $devices->usesDatabaseSessions(),
        ]);
    }

    public function updatePassword(Request $request, Devices $devices): RedirectResponse
    {
        $user = $this->user($request);

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRules::make()],
        ]);

        $user->forceFill(['password' => (string) $request->input('password')])->save();
        $devices->logoutOthers($user, $request->session()->getId());
        $request->session()->regenerate();
        Audit::record('auth.password_changed', subject: $user);

        return back()->with('status', __('dk::auth.profile.password_updated'));
    }

    public function regenerateRecoveryCodes(Request $request, RecoveryCodes $recovery): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless(method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled(), 404);

        $codes = $recovery->generate();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return redirect()->route('dk.2fa.recovery-codes')->with('dk.2fa.recovery_codes', $codes);
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        if (method_exists($user, 'requiresTwoFactor') && $user->requiresTwoFactor()) {
            return back()->withErrors(['two_factor' => __('dk::auth.profile.two_factor_cannot_disable')]);
        }

        if (method_exists($user, 'resetTwoFactor')) {
            $user->resetTwoFactor();
        }

        return back()->with('status', __('dk::auth.profile.two_factor_disabled'));
    }

    public function logoutOtherSessions(Request $request, Devices $devices): RedirectResponse
    {
        $devices->logoutOthers($this->user($request), $request->session()->getId());

        return back()->with('status', __('dk::auth.profile.sessions_ended'));
    }

    private function user(Request $request): Model
    {
        $user = $request->user();
        abort_unless($user instanceof Model, 403);

        return $user;
    }
}
