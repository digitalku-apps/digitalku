<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Auth;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\PasswordRules;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** First sign-in with a generated password (or after an admin reset): choose a new one. */
class ForcedPasswordChangeController
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->required($request)) {
            return redirect()->route('dk.admin.dashboard');
        }

        return view('dk::auth.change-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof Model && $this->required($request), 403);

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRules::make()],
        ]);

        $user->forceFill(['password' => (string) $request->input('password'), 'password_change_required' => false])->save();
        $request->session()->regenerate();
        Audit::record('auth.password_changed', subject: $user);

        return redirect()->intended(route('dk.admin.dashboard'))->with('status', __('dk::auth.change_password.done'));
    }

    private function required(Request $request): bool
    {
        return (bool) $request->user()?->getAttribute('password_change_required');
    }
}
