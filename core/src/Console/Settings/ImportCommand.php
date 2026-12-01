<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Settings;

use Digitalku\Core\Settings\SettingsTransfer;
use Illuminate\Console\Command;

class ImportCommand extends Command
{
    protected $signature = 'dk:settings:import {file} {--force : Apply without confirmation}';

    protected $description = 'Import settings from a JSON export (shows a preview first)';

    public function handle(SettingsTransfer $transfer): int
    {
        $file = (string) $this->argument('file');
        $payload = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($payload)) {
            $this->components->error("Cannot read [{$file}].");

            return self::FAILURE;
        }

        try {
            $rows = $transfer->preview($payload);
        } catch (\InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Key', 'Status', 'Note'], array_map(fn (array $row) => [
            $row['key'], $row['status'], $row['error'] ?? '',
        ], $rows));

        $changed = count(array_filter($rows, fn (array $row) => $row['status'] === 'changed'));

        if ($changed === 0) {
            $this->components->info('Nothing to import.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Apply {$changed} change(s)?")) {
            return self::SUCCESS;
        }

        $applied = $transfer->apply($payload);
        $this->components->info(count($applied).' settings imported.');

        return self::SUCCESS;
    }
}
