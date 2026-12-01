<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Modules;

use Digitalku\Core\Modules\ModuleException;
use Digitalku\Core\Modules\ModuleManager;
use Illuminate\Console\Command;

class UninstallCommand extends Command
{
    protected $signature = 'dk:module:uninstall {name} {--force : Skip the confirmation}';

    protected $description = 'Uninstall a Digitalku module: roll back its migrations (its data is deleted) and remove its permissions';

    public function handle(ModuleManager $modules): int
    {
        $name = (string) $this->argument('name');

        if (! $this->option('force') && ! $this->confirm("Uninstall [{$name}]? All data stored by this module will be deleted.")) {
            return self::FAILURE;
        }

        try {
            $modules->uninstall($name);
        } catch (ModuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$name}] uninstalled. Remove its package with Composer to delete the files.");

        return self::SUCCESS;
    }
}
