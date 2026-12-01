<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use FilesystemIterator;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

/**
 * Backup zip layout:
 *   manifest.json   app/core/module versions, driver, method, checksums
 *   database.sql    database dump (database / full)
 *   files/...       copies of config('dk-backup.paths') (files / full)
 *   env/.env        only when "include .env" is on
 */
final class Archive
{
    public const MANIFEST = 'manifest.json';

    public const DATABASE = 'database.sql';

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array{database?: string, files?: bool, env?: bool}  $parts
     */
    public static function create(string $zipPath, array $manifest, array $parts, ?string $password = null): void
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new BackupFailed(__('backup::backup.errors.zip_write'));
        }
        $entries = [];

        if (isset($parts['database'])) {
            $zip->addFile($parts['database'], self::DATABASE);
            $entries[] = self::DATABASE;
            $manifest['database_sha256'] = hash_file('sha256', $parts['database']);
        }
        if ($parts['files'] ?? false) {
            $count = 0;
            foreach (self::sourceFiles() as $absolute => $relative) {
                $zip->addFile($absolute, 'files/'.$relative);
                $entries[] = 'files/'.$relative;
                $count++;
            }
            $manifest['files'] = $count;
        }
        if (($parts['env'] ?? false) && is_file(base_path('.env'))) {
            $zip->addFile(base_path('.env'), 'env/.env');
            $entries[] = 'env/.env';
        }

        $zip->addFromString(self::MANIFEST, (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        if ($password !== null && $password !== '') {
            foreach ($entries as $name) {
                $zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password);
            }
        }
        if (! $zip->close()) {
            throw new BackupFailed(__('backup::backup.errors.zip_write'));
        }
    }

    /** @return array<string, mixed> */
    public static function manifest(string $zipPath): array
    {
        $zip = self::open($zipPath);
        $json = $zip->getFromName(self::MANIFEST);
        $zip->close();
        $data = is_string($json) ? json_decode($json, true) : null;
        if (! is_array($data) || ($data['format'] ?? null) !== 'dk-backup') {
            throw new BackupFailed(__('backup::backup.errors.manifest'));
        }

        return $data;
    }

    public static function open(string $zipPath, ?string $password = null): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new BackupFailed(__('backup::backup.errors.zip_read'));
        }
        if ($password !== null && $password !== '') {
            $zip->setPassword($password);
        }

        return $zip;
    }

    public static function encrypted(string $zipPath): bool
    {
        $zip = self::open($zipPath);
        $encrypted = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (is_array($stat) && $stat['encryption_method'] !== 0) {
                $encrypted = true;
                break;
            }
        }
        $zip->close();

        return $encrypted;
    }

    /**
     * Extract the database dump and/or files into $dir; checks the dump against the manifest.
     *
     * @param  array<string, mixed>  $manifest
     */
    public static function extract(string $zipPath, string $dir, array $manifest, ?string $password, bool $database, bool $files): void
    {
        File::deleteDirectory($dir);
        File::ensureDirectoryExists($dir);
        $zip = self::open($zipPath, $password);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (str_contains($name, '..') || str_starts_with($name, '/')) {
                $zip->close();

                throw new BackupFailed(__('backup::backup.errors.zip_read'));
            }
            if (($database && $name === self::DATABASE) || ($files && str_starts_with($name, 'files/'))) {
                $names[] = $name;
            }
        }
        $ok = $names === [] || $zip->extractTo($dir, $names);
        $zip->close();
        if (! $ok) {
            throw new BackupFailed(__('backup::backup.errors.password'));
        }
        if ($database) {
            $sql = $dir.'/'.self::DATABASE;
            if (! is_file($sql) || ! hash_equals((string) ($manifest['database_sha256'] ?? ''), (string) hash_file('sha256', $sql))) {
                throw new BackupFailed(__('backup::backup.errors.checksum'));
            }
        }
    }

    /** @return iterable<string, string> absolute path → path relative to the app root */
    public static function sourceFiles(): iterable
    {
        $root = rtrim(base_path(), '/').'/';
        $exclude = array_map(fn ($p) => trim((string) $p, '/'), (array) config('dk-backup.exclude', []));
        $exclude[] = trim(str_replace($root, '', Disks::localPath()), '/');

        foreach ((array) config('dk-backup.paths', ['storage/app']) as $path) {
            $dir = $root.trim((string) $path, '/');
            if (! is_dir($dir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $relative = substr($file->getPathname(), strlen($root));
                foreach ($exclude as $skip) {
                    if ($skip !== '' && ($relative === $skip || str_starts_with($relative, $skip.'/'))) {
                        continue 2;
                    }
                }
                yield $file->getPathname() => $relative;
            }
        }
    }
}
