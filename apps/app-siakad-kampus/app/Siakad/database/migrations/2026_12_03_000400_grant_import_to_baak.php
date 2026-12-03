<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Installs made before student/lecturer import existed never got the BAAK
 * default "import-export.imports.create" (permission sync grants defaults
 * only for permissions it creates). Fresh installs: the permission does not
 * exist yet here, so this does nothing and the sync grants it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $role = Role::query()->where('name', 'baak')->where('guard_name', 'web')->first();
        $permission = Permission::query()->where('name', 'import-export.imports.create')->where('guard_name', 'web')->first();

        if ($role !== null && $permission !== null && ! $role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Keep the grant: an admin may have ticked it on purpose.
    }
};
