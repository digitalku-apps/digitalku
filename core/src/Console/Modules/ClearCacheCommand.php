<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Modules;

use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Console\Command;

/** Separate command because `optimize:clear` calls commands by name only (no options). */
class ClearCacheCommand extends Command
{
    protected $signature = 'dk:module:clear';

    protected $description = 'Remove the Digitalku module cache file';

    public function handle(ModuleManager $modules): int
    {
        $modules->clearCache();
        $this->components->info('Module cache cleared.');

        return self::SUCCESS;
    }
}
