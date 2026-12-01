<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Users\UserGuard;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * "Log in as" another user (spec 03 §4).
 *
 * The session is switched to the target without firing the Login event, so no
 * login audit, device record or new-device notification happens for the target.
 * The original admin id is kept in the session; audit entries get impersonator_id.
 */
final class Impersonation
{
    public const int MINUTES = 30;

    public const string KEY = 'dk.impersonator_id';

    public const string STARTED = 'dk.impersonate_started_at';

    public static function active(): bool
    {
        return session()->has(self::KEY);
    }

    public static function impersonatorId(): ?int
    {
        $id = session(self::KEY);

        return is_numeric($id) ? (int) $id : null;
    }

    public static function expired(): bool
    {
        return self::active() && now()->getTimestamp() - (int) session(self::STARTED, 0) > self::MINUTES * 60;
    }

    public static function canImpersonate(?Model $actor, Model $target): bool
    {
        if ($actor === null || self::active() || $actor->is($target) || ! self::allows($actor, 'core.users.impersonate')) {
            return false;
        }
        if (UserGuard::isSuperAdmin($target) || ! (bool) ($target->getAttribute('is_active') ?? true)) {
            return false;
        }
        $targetIsAdmin = method_exists($target, 'hasRole') && $target->hasRole(PermissionRegistry::ADMIN);

        return UserGuard::isSuperAdmin($actor) || ! $targetIsAdmin;
    }

    public static function start(Model $actor, Model&Authenticatable $target): void
    {
        abort_unless(self::canImpersonate($actor, $target), 403);

        Audit::record('auth.impersonate_started', subject: $target, properties: ['impersonator' => $actor->getKey()]);

        session()->regenerate();
        session()->forget('auth.password_confirmed_at');
        self::switchTo($target);
        session()->put(self::KEY, $actor->getKey());
        session()->put(self::STARTED, now()->getTimestamp());
    }

    public static function stop(bool $expired = false): bool
    {
        $id = self::impersonatorId();
        if ($id === null) {
            return false;
        }

        $target = Auth::user();
        if ($target instanceof Model) {
            Audit::record('auth.impersonate_stopped', subject: $target, properties: ['impersonator' => $id, 'expired' => $expired]);
        }

        session()->forget([self::KEY, self::STARTED, 'auth.password_confirmed_at']);
        session()->regenerate();

        $admin = Users::model()::query()->find($id);
        if ($admin instanceof Authenticatable) {
            self::switchTo($admin);
        } else {
            Auth::guard()->logout();
        }

        return true;
    }

    private static function switchTo(Authenticatable $user): void
    {
        // The admin area uses the session guard.
        $guard = Auth::guard();
        session()->put($guard->getName(), $user->getAuthIdentifier());
        // Keep Laravel's AuthenticateSession middleware (if used) from logging the switch out.
        session()->put('password_hash_'.Auth::getDefaultDriver(), $user->getAuthPassword());
        $guard->setUser($user);
    }

    private static function allows(?Model $user, string $ability): bool
    {
        return $user instanceof Authorizable && $user->can($ability);
    }
}
