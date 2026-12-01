<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Modules;

use Digitalku\Core\Modules\ModuleException;
use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Console\Command;

class DisableCommand extends Command
{
    protected $signature = 'dk:module:disable {name}';

    protected $description = 'Disable a Digitalku module (data is kept)';

    public function handle(ModuleManager $modules): int
    {
        try {
            $modules->disable((string) $this->argument('name'));
        } catch (ModuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$this->argument('name')}] disabled.");

        return self::SUCCESS;
    }
}
