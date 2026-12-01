<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Auth;

use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Re-confirm the password before sensitive actions (valid 15 minutes). */
class ConfirmPasswordController
{
    public const TIMEOUT = 900;

    public function show(Factory $views): View
    {
        return $views->make('dk::auth.confirm-password');
    }

    public function store(Request $request, Hasher $hasher): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        if (! $hasher->check((string) $request->input('password'), (string) $request->user()?->getAuthPassword())) {
            throw ValidationException::withMessages(['password' => __('dk::auth.password_mismatch')]);
        }

        $request->session()->passwordConfirmed();

        return redirect()->intended(route('dk.admin.dashboard'));
    }
}
