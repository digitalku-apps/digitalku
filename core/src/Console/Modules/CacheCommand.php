<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Modules;

use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Console\Command;

class CacheCommand extends Command
{
    protected $signature = 'dk:module:cache {--clear : Remove the cache file instead}';

    protected $description = 'Build (or clear) the Digitalku module cache';

    public function handle(ModuleManager $modules): int
    {
        if ($this->option('clear')) {
            $modules->clearCache();
            $this->components->info('Module cache cleared.');

            return self::SUCCESS;
        }

        $modules->rebuildCache();
        $this->components->info('Module cache built: '.$modules->cachePath());

        return self::SUCCESS;
    }
}
