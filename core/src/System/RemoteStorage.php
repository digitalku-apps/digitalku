<?php

declare(strict_types=1);

namespace Digitalku\Core\System;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Remote disk from Settings → Storage (Amazon S3, Cloudflare R2 or another
 * S3-compatible service), registered as the "dk-remote" filesystem disk.
 * Backup and media pick "local" or "dk-remote".
 */
final class RemoteStorage
{
    public const DISK = 'dk-remote';

    public const DRIVERS = ['none', 's3', 'r2', 's3_compatible'];

    public static function configured(): bool
    {
        return self::config() !== null;
    }

    /** @return array<string, mixed>|null Laravel s3 disk config */
    public static function config(): ?array
    {
        $driver = (string) setting('storage.remote.driver', 'none');
        $bucket = (string) setting('storage.remote.bucket', '');
        if ($driver === 'none' || ! in_array($driver, self::DRIVERS, true) || $bucket === '') {
            return null;
        }

        $endpoint = trim((string) setting('storage.remote.endpoint', ''));

        return array_filter([
            'driver' => 's3',
            'key' => (string) setting('storage.remote.key', ''),
            'secret' => (string) setting('storage.remote.secret', ''),
            'region' => (string) (setting('storage.remote.region') ?: ($driver === 'r2' ? 'auto' : 'us-east-1')),
            'bucket' => $bucket,
            'endpoint' => $endpoint !== '' ? $endpoint : null,
            'url' => filled(setting('storage.remote.url')) ? (string) setting('storage.remote.url') : null,
            'root' => trim((string) setting('storage.remote.prefix', ''), '/') ?: null,
            'use_path_style_endpoint' => $driver !== 's3' && (bool) setting('storage.remote.path_style', $driver === 's3_compatible'),
            'throw' => true,
            'visibility' => 'private',
        ], fn ($v) => $v !== null);
    }

    /** Put the disk into config('filesystems.disks') (again after the settings changed). */
    public static function register(): void
    {
        $config = self::config();
        if ($config === null) {
            return;
        }
        config(['filesystems.disks.'.self::DISK => $config]);
        Storage::forgetDisk(self::DISK);
    }

    /** @return array<string, string> disk name → label, for modules (backup, media) */
    public static function diskOptions(): array
    {
        $options = ['local' => __('dk::storage.disk_local')];
        if (self::configured()) {
            $options[self::DISK] = __('dk::storage.disk_remote', ['driver' => __('dk::storage.drivers.'.setting('storage.remote.driver'))]);
        }

        return $options;
    }

    /**
     * Write, read and delete a test file. Returns null when it works, else the error.
     *
     * @param  array<string, mixed>|null  $config
     */
    public static function test(?array $config = null): ?string
    {
        $config ??= self::config();
        if ($config === null) {
            return __('dk::storage.not_configured');
        }

        try {
            /** @var Filesystem $disk */
            $disk = Storage::build($config);
            $file = '.digitalku-test-'.Str::random(8).'.txt';
            $content = 'digitalku '.now()->toIso8601String();
            $disk->put($file, $content);
            $read = $disk->get($file);
            $disk->delete($file);

            return $read === $content ? null : __('dk::storage.read_mismatch');
        } catch (Throwable $e) {
            return Str::limit($e->getMessage(), 300);
        }
    }
}
