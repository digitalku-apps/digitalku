<?php

declare(strict_types=1);

namespace Digitalku\Core\Access;

use Digitalku\Core\Modules\Events\ModuleEnabled;

final class SyncPermissionsOnModuleEnabled
{
    public function __construct(private readonly PermissionRegistry $permissions) {}

    public function handle(ModuleEnabled $event): void
    {
        $this->permissions->sync();
    }
}
