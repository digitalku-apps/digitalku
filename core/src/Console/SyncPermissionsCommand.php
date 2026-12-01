<?php

declare(strict_types=1);

namespace Digitalku\Core\Console;

use Digitalku\Core\Access\PermissionRegistry;
use Illuminate\Console\Command;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'dk:permissions:sync {--prune : Delete permissions that are no longer registered}';

    protected $description = 'Create registered roles and permissions and apply default grants';

    public function handle(PermissionRegistry $permissions): int
    {
        $result = $permissions->sync(prune: (bool) $this->option('prune'));

        $this->components->twoColumnDetail('New roles', (string) count($result['roles']));
        $this->components->twoColumnDetail('New permissions', (string) count($result['permissions']));

        if ($this->option('prune')) {
            $this->components->twoColumnDetail('Pruned permissions', (string) count($result['pruned']));
        }

        return self::SUCCESS;
    }
}
