<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Settings;

use Digitalku\Core\Settings\SettingsStore;
use Illuminate\Console\Command;

class ClearCacheCommand extends Command
{
    protected $signature = 'dk:settings:cache-clear';

    protected $description = 'Clear the settings cache';

    public function handle(SettingsStore $settings): int
    {
        $settings->flush();
        $this->components->info('Settings cache cleared.');

        return self::SUCCESS;
    }
}
