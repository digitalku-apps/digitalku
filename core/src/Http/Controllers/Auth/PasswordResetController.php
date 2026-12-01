<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Auth;

use Digitalku\Core\Auth\Devices;
use Digitalku\Core\Auth\Mail;
use Digitalku\Core\Auth\PasswordRules;
use Digitalku\Core\Auth\Users;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/** Reset by email link. Only possible when SMTP works and the user has an email. */
class PasswordResetController
{
    public function request(Factory $views): View
    {
        return $views->make('dk::auth.forgot-password', ['mailConfigured' => Mail::isConfigured()]);
    }

    public function email(Request $request): RedirectResponse
    {
        abort_unless(Mail::isConfigured(), 404);
        $request->validate(['username' => ['required', 'string', 'max:50']]);

        $user = Users::findByUsername((string) $request->input('username'));

        if ($user !== null && filled($user->getAttribute('email')) && (! method_exists($user, 'isActive') || $user->isActive())) {
            $status = Password::broker()->sendResetLink(['username' => $user->getAttribute('username')]);

            if ($status === Password::RESET_THROTTLED) {
                throw ValidationException::withMessages(['username' => __($status)]);
            }
        }

        // Same answer whether or not the account exists or has an email.
        return back()->with('status', __('dk::auth.reset.sent'));
    }

    public function edit(Request $request, string $token, Factory $views): View
    {
        return $views->make('dk::auth.reset-password', ['token' => $token, 'username' => (string) $request->query('username')]);
    }

    public function update(Request $request, Devices $devices): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'confirmed', PasswordRules::make()],
        ]);

        $status = Password::broker()->reset(
            [
                'username' => mb_strtolower((string) $request->input('username')),
                'password' => (string) $request->input('password'),
                'password_confirmation' => (string) $request->input('password_confirmation'),
                'token' => (string) $request->input('token'),
            ],
            function ($user, string $password) use ($devices) {
                if ($user instanceof Model && $user instanceof Authenticatable) {
                    $user->forceFill(['password' => $password])->save();
                    $devices->logoutOthers($user, null);
                    event(new PasswordReset($user));
                }
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['username' => __($status === Password::INVALID_TOKEN ? 'dk::auth.reset.invalid' : $status)]);
        }

        return redirect()->route('dk.login')->with('status', __('dk::auth.reset.done'));
    }

    /** Link sent in the reset email. */
    public static function url(object $user, string $token): string
    {
        return route('dk.password.reset', [
            'token' => $token,
            'username' => $user instanceof Model ? $user->getAttribute('username') : null,
        ]);
    }
}
