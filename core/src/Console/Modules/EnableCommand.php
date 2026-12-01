<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Modules;

use Digitalku\Core\Modules\ModuleException;
use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Console\Command;

class EnableCommand extends Command
{
    protected $signature = 'dk:module:enable {name} {--no-migrate : Do not run the module migrations}';

    protected $description = 'Enable a Digitalku module';

    public function handle(ModuleManager $modules): int
    {
        try {
            $modules->enable((string) $this->argument('name'), migrate: ! $this->option('no-migrate'));
        } catch (ModuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$this->argument('name')}] enabled.");

        return self::SUCCESS;
    }
}
