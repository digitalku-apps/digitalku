<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Modules;

use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Console\Command;

class SyncCommand extends Command
{
    protected $signature = 'dk:module:sync';

    protected $description = 'Register newly installed modules, update versions and rebuild the module cache';

    public function handle(ModuleManager $modules): int
    {
        $changed = $modules->sync();

        $this->components->info($changed === []
            ? 'Modules are up to date.'
            : 'Synced: '.implode(', ', $changed));

        return self::SUCCESS;
    }
}
