<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Audit;

use Digitalku\Core\Audit\AuditEntry;
use Illuminate\Console\Command;

class PruneCommand extends Command
{
    protected $signature = 'dk:audit:prune {--days= : Override Settings → System → Data retention}';

    protected $description = 'Delete audit log entries older than the retention period (0 = keep forever)';

    public function handle(): int
    {
        $days = $this->option('days') !== null ? (int) $this->option('days') : (int) setting('system.retention.audit_days', 365);

        if ($days <= 0) {
            $this->components->info(__('dk::audit.cli.kept_forever'));

            return self::SUCCESS;
        }

        $deleted = AuditEntry::query()->where('created_at', '<', now()->subDays($days))->delete();
        $this->components->info(__('dk::audit.cli.pruned', ['count' => $deleted, 'days' => $days]));

        return self::SUCCESS;
    }
}
