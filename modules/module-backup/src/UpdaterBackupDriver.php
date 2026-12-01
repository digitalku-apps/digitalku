<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use Digitalku\Modules\Updater\Contracts\BackupDriver;

/** Full local backup before an update; database restore when the update rolls back. */
class UpdaterBackupDriver implements BackupDriver
{
    public function __construct(private readonly BackupManager $backups) {}

    public function backup(string $trigger): string
    {
        return (string) $this->backups->run('full', [Disks::LOCAL], $trigger, null, auth()->id() !== null ? (int) auth()->id() : null)->id;
    }

    public function restoreDatabase(string $id): void
    {
        $record = BackupRecord::query()->findOrFail((int) $id);
        // Old code is back in place: no migrations, and no second safety backup.
        $this->backups->restore($record, database: true, files: false, safety: false, migrate: false);
    }
}
