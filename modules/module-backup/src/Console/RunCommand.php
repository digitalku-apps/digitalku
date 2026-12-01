<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Console;

use Digitalku\Modules\Backup\BackupFailed;
use Digitalku\Modules\Backup\BackupManager;
use Illuminate\Console\Command;

class RunCommand extends Command
{
    protected $signature = 'dk:backup:run
        {--type= : database, files or full (default: full, or the scheduled type)}
        {--disk=* : Destination(s); default from settings}
        {--note= : Note}
        {--scheduled : Run as the scheduled backup}';

    protected $description = 'Make a backup';

    public function handle(BackupManager $backups): int
    {
        $scheduled = (bool) $this->option('scheduled');
        $type = (string) ($this->option('type') ?: ($scheduled ? setting('system.backup.scheduled_type', 'full') : 'full'));
        $disks = array_values(array_filter((array) $this->option('disk'))) ?: null;

        try {
            $record = $backups->run($type, $disks, $scheduled ? 'scheduled' : 'manual', $this->option('note') ?: null);
        } catch (BackupFailed $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(__('backup::backup.messages.created', ['name' => (string) $record->path]));

        return self::SUCCESS;
    }
}
