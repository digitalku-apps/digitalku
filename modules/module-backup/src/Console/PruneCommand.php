<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Console;

use Digitalku\Modules\Backup\BackupManager;
use Illuminate\Console\Command;

class PruneCommand extends Command
{
    protected $signature = 'dk:backup:prune';

    protected $description = 'Delete old backups according to the retention settings';

    public function handle(BackupManager $backups): int
    {
        $this->components->info(__('backup::backup.messages.pruned', ['count' => $backups->prune()]));

        return self::SUCCESS;
    }
}
