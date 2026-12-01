<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Console;

use Digitalku\Modules\Backup\BackupRecord;
use Illuminate\Console\Command;

class ListCommand extends Command
{
    protected $signature = 'dk:backup:list {--limit=20}';

    protected $description = 'Show the backup history';

    public function handle(): int
    {
        $rows = BackupRecord::query()->latest('id')->limit((int) $this->option('limit'))->get()
            ->map(fn (BackupRecord $r) => [$r->id, $r->created_at?->toDateTimeString(), $r->type, $r->status, $r->trigger, implode(',', $r->disks), $r->size !== null ? round($r->size / 1048576, 1).' MB' : '', (string) $r->path]);
        $this->table(['ID', 'Time', 'Type', 'Status', 'Trigger', 'Disks', 'Size', 'File'], $rows);

        return self::SUCCESS;
    }
}
