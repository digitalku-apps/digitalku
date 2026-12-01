<?php

declare(strict_types=1);

namespace Digitalku\Core\Access;

use Digitalku\Core\Modules\Events\ModuleUninstalled;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Permissions are named {module}.{resource}.{action}; drop the module's ones (spec 03 §2). */
final class RemovePermissionsOnModuleUninstalled
{
    public function handle(ModuleUninstalled $event): void
    {
        Permission::query()->where('name', 'like', $event->module->name.'.%')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
