<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Roles;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Users\UserGuard;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/** Who may edit which role and which permissions (no privilege escalation). */
final class RoleGuard
{
    public static function canEdit(?Model $actor, Role $role): bool
    {
        return $actor !== null
            && $role->name !== PermissionRegistry::SUPER_ADMIN
            && self::allows($actor, 'core.roles.update')
            // Non-super-admins cannot change a role they hold themselves.
            && (UserGuard::isSuperAdmin($actor) || ! (method_exists($actor, 'hasRole') && $actor->hasRole($role->name)));
    }

    public static function canDelete(?Model $actor, Role $role): bool
    {
        return $actor !== null
            && self::allows($actor, 'core.roles.delete')
            && ! app(PermissionRegistry::class)->isSystemRole($role->name)
            && ! in_array($role->name, [PermissionRegistry::SUPER_ADMIN, PermissionRegistry::ADMIN, PermissionRegistry::USER], true);
    }

    /**
     * Permissions the actor may grant or revoke: everything for a Super Admin,
     * otherwise only permissions the actor holds.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public static function grantable(?Model $actor, array $names): array
    {
        if (UserGuard::isSuperAdmin($actor)) {
            return $names;
        }

        return array_values(array_filter($names, fn (string $n) => self::allows($actor, $n)));
    }

    private static function allows(?Model $user, string $ability): bool
    {
        return $user instanceof Authorizable && $user->can($ability);
    }
}
