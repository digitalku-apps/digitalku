<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Notifications;

use Digitalku\Core\Notifications\MailLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneCommand extends Command
{
    protected $signature = 'dk:notifications:prune';

    protected $description = 'Delete old in-app notifications (Settings → System → Data retention) and the 30-day email log';

    public function handle(MailLog $log): int
    {
        $days = (int) setting('system.retention.notification_days', 90);
        $deleted = $days > 0 ? DB::table('notifications')->where('created_at', '<', now()->subDays($days))->delete() : 0;
        $mails = $log->prune();

        $this->components->info(__('dk::notifications.cli.pruned', ['count' => $deleted, 'mails' => $mails]));

        return self::SUCCESS;
    }
}
