<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Illuminate\Auth\Events\Failed;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Login steps shared by the login and 2FA challenge controllers.
 * A user who passed the password step but not 2FA is kept in the session
 * under PENDING_KEY until the challenge succeeds.
 */
class Authenticator
{
    public const PENDING_KEY = 'dk.login.pending';

    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Hasher $hasher,
        private readonly Dispatcher $events,
        private readonly Devices $devices,
    ) {}

    /** Validate username + password; null when they do not match. */
    public function validate(string $username, string $password): ?Model
    {
        $user = Users::findByUsername($username);

        if ($user === null || ! $this->hasher->check($password, (string) $user->getAttribute('password'))) {
            $this->events->dispatch(new Failed('web', $user instanceof Authenticatable ? $user : null, ['username' => $username]));

            return null;
        }

        return $user;
    }

    public function startChallenge(Request $request, Model $user, bool $remember): void
    {
        $request->session()->put(self::PENDING_KEY, [
            'id' => $user->getKey(),
            'remember' => $remember,
            'expires' => time() + 600,
        ]);
    }

    public function pendingUser(Request $request): ?Model
    {
        /** @var array{id: mixed, remember: bool, expires: int}|null $pending */
        $pending = $request->session()->get(self::PENDING_KEY);

        if ($pending === null || $pending['expires'] < time()) {
            return null;
        }

        return Users::find($pending['id']);
    }

    public function pendingRemember(Request $request): bool
    {
        return (bool) ($request->session()->get(self::PENDING_KEY)['remember'] ?? false);
    }

    public function login(Request $request, Model $user, bool $remember): void
    {
        $request->session()->forget(self::PENDING_KEY);

        if ($user instanceof Authenticatable) {
            $this->auth->guard()->login($user, $remember);
        }

        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        $this->devices->record($user, $request);
    }
}
