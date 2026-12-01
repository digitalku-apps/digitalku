<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Theme;

use Digitalku\Core\Theme\ThemeException;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Console\Command;

class ActivateCommand extends Command
{
    protected $signature = 'dk:theme:activate {name}';

    protected $description = 'Activate a frontend theme';

    public function handle(ThemeManager $themes): int
    {
        try {
            $theme = $themes->activate((string) $this->argument('name'));
        } catch (ThemeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Theme [{$theme->name}] activated.");

        return self::SUCCESS;
    }
}
