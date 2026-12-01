<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Settings;

use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Settings\SettingsStore;
use Illuminate\Console\Command;

class GetCommand extends Command
{
    protected $signature = 'dk:settings:get {key}';

    protected $description = 'Show a setting value';

    public function handle(SettingsStore $settings, SettingsRegistry $registry): int
    {
        $key = (string) $this->argument('key');

        if ($registry->field($key) === null) {
            $this->components->error("Unknown setting [{$key}].");

            return self::FAILURE;
        }

        $this->line((string) json_encode($settings->get($key), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
