<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** A backup failed (sent to Super Admins). */
class BackupFailedNotification extends DkNotification
{
    public function __construct(
        public readonly int $backupId,
        public readonly string $error,
    ) {}

    public function type(): string
    {
        return 'backup.failed';
    }

    public function title(): string
    {
        return __('backup::backup.notification.title');
    }

    public function lines(): array
    {
        return [__('backup::backup.notification.body'), mb_strimwidth($this->error, 0, 300, '…')];
    }

    public function url(): ?string
    {
        return route('dk.backup.admin.index');
    }

    public function icon(): string
    {
        return 'database-backup';
    }

    public function level(): string
    {
        return 'danger';
    }
}
