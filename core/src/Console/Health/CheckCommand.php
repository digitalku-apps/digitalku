<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Health;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Auth\Users;
use Digitalku\Core\Health\HealthFailed;
use Digitalku\Core\Health\HealthRegistry;
use Digitalku\Core\Health\Status;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

class CheckCommand extends Command
{
    protected $signature = 'dk:health:check {--notify : Notify Super Admins when a check failed}';

    protected $description = 'Run the health checks';

    public function handle(HealthRegistry $health): int
    {
        $results = $health->run();
        $checks = $health->checks();
        $failed = [];

        $rows = [];
        foreach ($results as $key => $result) {
            $label = $checks[$key]['label']->resolve();
            $rows[] = [$result->status->value, $label, $result->message];
            if ($result->status === Status::Failed) {
                $failed[] = $label;
            }
        }
        $this->table(['Status', 'Check', 'Message'], $rows);

        if ($failed !== [] && $this->option('notify')) {
            try {
                $admins = (new (Users::model()))->newQuery()
                    ->whereHas('roles', fn ($q) => $q->where('name', PermissionRegistry::SUPER_ADMIN))->get();
                Notification::send($admins, new HealthFailed($failed));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }
}
