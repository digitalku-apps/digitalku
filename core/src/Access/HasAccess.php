<?php

declare(strict_types=1);

namespace Digitalku\Core\Access;

use Spatie\Permission\Traits\HasRoles;

/**
 * Add to the application's User model.
 */
trait HasAccess
{
    use HasRoles;

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(PermissionRegistry::SUPER_ADMIN);
    }
}
