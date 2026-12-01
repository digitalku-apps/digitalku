<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Settings;

use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Settings\SettingsStore;
use Illuminate\Console\Command;

class SetCommand extends Command
{
    protected $signature = 'dk:settings:set {key} {value : JSON value, or plain text} {--reset : Restore the default instead}';

    protected $description = 'Change a setting value';

    public function handle(SettingsStore $settings, SettingsRegistry $registry): int
    {
        $key = (string) $this->argument('key');
        $field = $registry->field($key);

        if ($field === null) {
            $this->components->error("Unknown setting [{$key}].");

            return self::FAILURE;
        }

        if ($this->option('reset')) {
            $settings->forget($key);
            $this->components->info("Setting [{$key}] reset to default.");

            return self::SUCCESS;
        }

        $raw = (string) $this->argument('value');
        $value = json_decode($raw, true);
        $value = json_last_error() === JSON_ERROR_NONE ? $value : $raw;

        $validator = validator(['value' => $value], ['value' => $field->getRules()]);

        if ($validator->fails()) {
            $this->components->error((string) $validator->errors()->first('value'));

            return self::FAILURE;
        }

        $settings->set($key, $value);
        $this->components->info("Setting [{$key}] updated.");

        return self::SUCCESS;
    }
}
