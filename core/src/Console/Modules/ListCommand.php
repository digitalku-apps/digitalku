<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Modules;

use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Console\Command;

class ListCommand extends Command
{
    protected $signature = 'dk:module:list';

    protected $description = 'List installed Digitalku modules';

    public function handle(ModuleManager $modules): int
    {
        $rows = [];

        foreach ($modules->all() as $module) {
            $rows[] = [
                $module->name,
                $module->title(),
                $module->version,
                match (true) {
                    ! $modules->isInstalled($module->name) => '<fg=gray>not installed</>',
                    $modules->isEnabled($module->name) => '<fg=green>enabled</>',
                    default => '<fg=yellow>disabled</>',
                },
                implode(', ', $modules->unmetRequirements($module)) ?: '-',
            ];
        }

        if ($rows === []) {
            $this->components->info('No modules installed.');

            return self::SUCCESS;
        }

        $this->table(['Name', 'Title', 'Version', 'Status', 'Problems'], $rows);

        return self::SUCCESS;
    }
}
