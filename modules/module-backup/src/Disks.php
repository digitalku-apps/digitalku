<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use Digitalku\Core\System\RemoteStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Backup destinations: "local" (storage/dk-backups on this server) and
 * "dk-remote" (the S3/R2 disk from Settings → Storage).
 */
final class Disks
{
    public const LOCAL = 'local';

    /** @return array<string, string> name → label */
    public static function options(): array
    {
        return RemoteStorage::diskOptions();
    }

    public static function localPath(): string
    {
        return rtrim((string) (config('dk-backup.local_path') ?: storage_path('dk-backups')), '/');
    }

    public static function get(string $name): Filesystem
    {
        if ($name === self::LOCAL) {
            return Storage::build(['driver' => 'local', 'root' => self::localPath(), 'throw' => true]);
        }
        if ($name === RemoteStorage::DISK && RemoteStorage::configured()) {
            RemoteStorage::register();

            return Storage::disk(RemoteStorage::DISK);
        }

        throw new BackupFailed(__('backup::backup.errors.disk', ['disk' => $name]));
    }

    /** @return list<string> configured destinations (setting), limited to available disks */
    public static function selected(): array
    {
        $chosen = array_values(array_intersect((array) setting('system.backup.disks', [self::LOCAL]), array_keys(self::options())));

        return $chosen !== [] ? array_map('strval', $chosen) : [self::LOCAL];
    }
}
