<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Logs;

use Digitalku\Core\Logs\LogFiles;
use Illuminate\Console\Command;

class PruneCommand extends Command
{
    protected $signature = 'dk:logs:prune {--days= : Override Settings → System → Data retention}';

    protected $description = 'Delete log files older than the retention period';

    public function handle(): int
    {
        $days = max(1, (int) ($this->option('days') ?? setting('system.retention.log_days', 14)));
        $deleted = LogFiles::default()->prune($days);
        $this->components->info("Deleted {$deleted} log file(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
