<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Settings;

use Digitalku\Core\Settings\SettingsTransfer;
use Illuminate\Console\Command;

class ExportCommand extends Command
{
    protected $signature = 'dk:settings:export {file} {--category=* : Only these categories} {--with-secrets : Include secret values in plain text}';

    protected $description = 'Export settings to a JSON file';

    public function handle(SettingsTransfer $transfer): int
    {
        $categories = $this->option('category') ?: null;
        $payload = $transfer->export($categories, (bool) $this->option('with-secrets'));

        file_put_contents((string) $this->argument('file'), json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        if ($this->option('with-secrets')) {
            $this->components->warn('The file contains secrets in plain text. Keep it safe.');
        }

        $this->components->info(count($payload['settings']).' settings exported.');

        return self::SUCCESS;
    }
}
