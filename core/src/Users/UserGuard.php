<?php

declare(strict_types=1);

namespace Digitalku\Core\Users;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Auth\Users;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/**
 * Who may do what to which user (spec 03):
 * - only a Super Admin manages Super Admins (edit, 2FA reset, deactivate, delete)
 * - only a Super Admin resets the 2FA of an Admin
 * - nobody deactivates or deletes themselves
 * - the last active Super Admin cannot be deactivated, deleted or demoted
 */
final class UserGuard
{
    public static function isSuperAdmin(?Model $user): bool
    {
        return $user !== null && method_exists($user, 'hasRole') && $user->hasRole(PermissionRegistry::SUPER_ADMIN);
    }

    public static function canManage(?Model $actor, Model $target): bool
    {
        return self::isSuperAdmin($actor) || ! self::isSuperAdmin($target);
    }

    public static function canResetTwoFactor(?Model $actor, Model $target): bool
    {
        if (self::isSuperAdmin($actor)) {
            return true;
        }

        return method_exists($target, 'hasAnyRole')
            && ! $target->hasAnyRole([PermissionRegistry::SUPER_ADMIN, PermissionRegistry::ADMIN]);
    }

    public static function canDeactivate(?Model $actor, Model $target): bool
    {
        return $actor !== null && ! $actor->is($target) && self::canManage($actor, $target) && ! self::isLastSuperAdmin($target);
    }

    public static function isLastSuperAdmin(Model $target): bool
    {
        if (! self::isSuperAdmin($target)) {
            return false;
        }

        return Users::model()::query()
            ->where('is_active', true)
            ->whereKeyNot($target->getKey())
            ->whereHas('roles', fn ($q) => $q->where('name', PermissionRegistry::SUPER_ADMIN))
            ->doesntExist();
    }

    /** @return array<string, string> role name → label the actor may assign */
    public static function assignableRoles(?Model $actor): array
    {
        $registry = app(PermissionRegistry::class);
        $labels = [];

        foreach (Role::query()->orderBy('id')->pluck('name') as $name) {
            if ($name === PermissionRegistry::SUPER_ADMIN && ! self::isSuperAdmin($actor)) {
                continue;
            }
            $labels[$name] = $registry->roleLabel($name);
        }

        return $labels;
    }
}
