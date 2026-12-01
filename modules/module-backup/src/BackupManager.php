<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Users;
use Digitalku\Core\Digitalku;
use Digitalku\Core\Modules\ModuleManager;
use Digitalku\Core\System\About;
use Digitalku\Modules\Backup\Database\NativeDumper;
use Digitalku\Modules\Backup\Database\PhpDumper;
use Digitalku\Modules\Backup\Notifications\BackupFailedNotification;
use Illuminate\Database\Connection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Backup & restore (spec 09 §4). */
class BackupManager
{
    // ------------------------------------------------------------------ backup

    /**
     * Make a backup and copy it to every destination.
     *
     * @param  list<string>|null  $disks  null = destinations from settings
     *
     * @throws BackupFailed (the failed row stays in the history)
     */
    public function run(string $type = 'full', ?array $disks = null, string $trigger = 'manual', ?string $note = null, ?int $userId = null): BackupRecord
    {
        if (! in_array($type, BackupRecord::TYPES, true)) {
            throw new BackupFailed(__('backup::backup.errors.type'));
        }
        $disks = $disks ?? Disks::selected();
        // Safety backups stay unencrypted so they can always be restored automatically.
        $password = in_array($trigger, ['manual', 'scheduled'], true) && setting('system.backup.encrypt', false)
            ? (string) setting('system.backup.password', '') : '';

        $record = BackupRecord::create([
            'type' => $type,
            'disks' => $disks,
            'status' => 'running',
            'trigger' => $trigger,
            'encrypted' => $password !== '',
            'created_by' => $userId,
            'started_at' => now(),
            'note' => $note,
        ]);

        @set_time_limit(0);
        $tmp = $this->tmpDir('backup-'.$record->id);

        try {
            $parts = ['files' => $record->includesFiles(), 'env' => $record->includesFiles() && (bool) setting('system.backup.include_env', false)];
            $method = null;
            if ($record->includesDatabase()) {
                $parts['database'] = $tmp.'/'.Archive::DATABASE;
                $method = $this->dumpDatabase($parts['database']);
            }

            $name = Str::slug(About::app()['name']).'-'.$type.'-'.now()->format('Y-m-d-His').'-'.$record->id.'.zip';
            $zip = $tmp.'/'.$name;
            Archive::create($zip, $this->manifest($type, $method, $password !== ''), $parts, $password);
            $checksum = (string) hash_file('sha256', $zip);

            foreach ($disks as $disk) {
                $stream = fopen($zip, 'rb');
                Disks::get($disk)->writeStream($name, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            $record->update([
                'path' => $name,
                'size' => (int) filesize($zip),
                'checksum' => $checksum,
                'method' => $method,
                'manifest' => Archive::manifest($zip),
                'status' => 'success',
                'finished_at' => now(),
            ]);
            Audit::record('backup.created', log: 'backup', subject: $record, properties: ['type' => $type, 'trigger' => $trigger, 'disks' => $disks]);
        } catch (Throwable $e) {
            $record->update(['status' => 'failed', 'error' => mb_strimwidth($e->getMessage(), 0, 2000), 'finished_at' => now()]);
            Audit::record('backup.failed', log: 'backup', subject: $record, properties: ['trigger' => $trigger, 'error' => $e->getMessage()]);
            $this->notifyAdmins(new BackupFailedNotification($record->id, $e->getMessage()));

            throw $e instanceof BackupFailed ? $e : new BackupFailed($e->getMessage(), previous: $e);
        } finally {
            File::deleteDirectory($tmp);
        }

        $this->prune();

        return $record->refresh();
    }

    /** Which dump method a backup would use now: native | php. */
    public function dumpMethod(?Connection $db = null): string
    {
        $db ??= DB::connection();
        if (setting('system.backup.method', 'auto') === 'php') {
            return 'php';
        }

        return (new NativeDumper($db))->dumpBinary() !== null ? 'native' : 'php';
    }

    /** @return string method used */
    private function dumpDatabase(string $file): string
    {
        $db = DB::connection();
        if ($this->dumpMethod($db) === 'native') {
            try {
                (new NativeDumper($db))->dump($file);

                return 'native';
            } catch (Throwable $e) {
                report($e); // fall back to the PHP dumper
            }
        }
        (new PhpDumper($db))->dump($file);

        return 'php';
    }

    /** @return array<string, mixed> */
    private function manifest(string $type, ?string $method, bool $encrypted): array
    {
        $modules = [];
        try {
            foreach (app(ModuleManager::class)->all() as $module) {
                $modules[$module->name] = $module->version;
            }
        } catch (Throwable) {
            // module table unavailable
        }
        $app = About::app();

        return [
            'format' => 'dk-backup',
            'format_version' => 1,
            'type' => $type,
            'app' => ['name' => $app['name'], 'version' => $app['version']],
            'core' => Digitalku::version(),
            'modules' => $modules,
            'driver' => DB::connection()->getDriverName(),
            'method' => $method,
            'encrypted' => $encrypted,
            'created_at' => now()->toIso8601String(),
        ];
    }

    // ------------------------------------------------------- files & history

    /**
     * A local copy of the backup zip. Remote-only backups are downloaded to a temp file.
     *
     * @return array{0: string, 1: bool} path, is temporary
     */
    public function localFile(BackupRecord $record): array
    {
        if ($record->status !== 'success' || $record->path === null) {
            throw new BackupFailed(__('backup::backup.errors.not_available'));
        }
        if (in_array(Disks::LOCAL, $record->disks, true) && is_file($path = Disks::localPath().'/'.$record->path)) {
            return [$path, false];
        }
        foreach ($record->disks as $disk) {
            try {
                $stream = Disks::get($disk)->readStream($record->path);
                if (! is_resource($stream)) {
                    continue;
                }
                $tmp = $this->tmpDir('download-'.$record->id).'/'.$record->path;
                $out = fopen($tmp, 'wb');
                stream_copy_to_stream($stream, $out ?: throw new BackupFailed(__('backup::backup.errors.not_available')));
                fclose($out);
                fclose($stream);

                return [$tmp, true];
            } catch (BackupFailed $e) {
                throw $e;
            } catch (Throwable) {
                continue;
            }
        }

        throw new BackupFailed(__('backup::backup.errors.not_available'));
    }

    public function download(BackupRecord $record): Response
    {
        if ($record->status === 'success' && $record->path !== null && ! in_array(Disks::LOCAL, $record->disks, true)) {
            try {
                return redirect()->away(Disks::get($record->disks[0])->temporaryUrl($record->path, now()->addMinutes(10)));
            } catch (Throwable) {
                // driver without temporary URLs: stream it
            }
        }
        [$path, $temporary] = $this->localFile($record);
        Audit::record('backup.downloaded', log: 'backup', subject: $record);

        return response()->download($path, $record->path)->deleteFileAfterSend($temporary);
    }

    public function delete(BackupRecord $record): void
    {
        if ($record->path !== null) {
            foreach ($record->disks as $disk) {
                try {
                    Disks::get($disk)->delete($record->path);
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
        Audit::record('backup.deleted', log: 'backup', subject: $record, properties: ['path' => $record->path]);
        $record->delete();
    }

    /** Add a backup zip from elsewhere to the history (local disk) so it can be restored. */
    public function storeUpload(UploadedFile $file, ?int $userId = null): BackupRecord
    {
        $manifest = Archive::manifest((string) $file->getRealPath());
        $name = 'upload-'.now()->format('Y-m-d-His').'-'.Str::random(6).'.zip';
        $checksum = (string) hash_file('sha256', (string) $file->getRealPath());
        File::ensureDirectoryExists(Disks::localPath());
        $file->move(Disks::localPath(), $name);

        $record = BackupRecord::create([
            'type' => in_array($manifest['type'] ?? null, BackupRecord::TYPES, true) ? $manifest['type'] : 'full',
            'disks' => [Disks::LOCAL],
            'path' => $name,
            'size' => (int) filesize(Disks::localPath().'/'.$name),
            'checksum' => $checksum,
            'status' => 'success',
            'trigger' => 'upload',
            'method' => $manifest['method'] ?? null,
            'encrypted' => (bool) ($manifest['encrypted'] ?? false),
            'manifest' => $manifest,
            'created_by' => $userId,
            'started_at' => now(),
            'finished_at' => now(),
            'note' => $file->getClientOriginalName(),
        ]);
        Audit::record('backup.uploaded', log: 'backup', subject: $record);

        return $record;
    }

    /**
     * Retention per destination: keep the newest N and/or drop backups older than N days.
     * Uploaded files are never pruned.
     */
    public function prune(): int
    {
        $keep = max(1, (int) setting('system.backup.keep', 7));
        $days = max(0, (int) setting('system.backup.days', 0));
        $removed = 0;

        foreach (array_keys(Disks::options()) as $disk) {
            $records = BackupRecord::query()->where('status', 'success')->where('trigger', '!=', 'upload')
                ->orderByDesc('id')->get()->filter(fn (BackupRecord $r) => in_array($disk, $r->disks, true))->values();

            foreach ($records as $i => $record) {
                $tooOld = $days > 0 && $record->created_at !== null && $record->created_at->lt(now()->subDays($days));
                if ($i < $keep && ! $tooOld) {
                    continue;
                }
                try {
                    if ($record->path !== null) {
                        Disks::get($disk)->delete($record->path);
                    }
                } catch (Throwable $e) {
                    report($e);
                }
                $left = array_values(array_diff($record->disks, [$disk]));
                $left === [] ? $record->delete() : $record->update(['disks' => $left]);
                $removed++;
            }
        }

        return $removed;
    }

    // ----------------------------------------------------------------- restore

    /**
     * Check that a backup can be restored here. Returns the manifest.
     *
     * @return array<string, mixed>
     */
    public function inspect(string $zip, ?BackupRecord $record = null): array
    {
        if ($record?->checksum !== null && ! hash_equals($record->checksum, (string) hash_file('sha256', $zip))) {
            throw new BackupFailed(__('backup::backup.errors.checksum'));
        }
        $manifest = Archive::manifest($zip);
        $app = About::app();
        if (($manifest['app']['name'] ?? null) !== $app['name']) {
            throw new BackupFailed(__('backup::backup.errors.other_app', ['app' => (string) ($manifest['app']['name'] ?? '?')]));
        }
        if (version_compare((string) ($manifest['app']['version'] ?? '0'), $app['version'], '>')) {
            throw new BackupFailed(__('backup::backup.errors.newer', ['version' => (string) $manifest['app']['version'], 'current' => $app['version']]));
        }

        return $manifest;
    }

    /**
     * Restore database and/or files (spec 09 §4 Restore steps 4–8).
     *
     * @param  bool  $safety  make a pre-restore backup first and fall back to it on failure
     *
     * @throws BackupFailed
     */
    public function restore(BackupRecord $record, bool $database = true, bool $files = true, ?string $password = null, bool $safety = true, bool $migrate = true, ?int $userId = null): void
    {
        $database = $database && $record->includesDatabase();
        $files = $files && $record->includesFiles();
        if (! $database && ! $files) {
            throw new BackupFailed(__('backup::backup.errors.nothing'));
        }

        @set_time_limit(0);
        ignore_user_abort(true);
        [$zip, $temporary] = $this->localFile($record);
        $tmp = $this->tmpDir('restore-'.$record->id);

        try {
            $manifest = $this->inspect($zip, $record);
            if (($manifest['encrypted'] ?? false) && ($password === null || $password === '')) {
                throw new BackupFailed(__('backup::backup.errors.password'));
            }
            Archive::extract($zip, $tmp, $manifest, $password, $database, $files);
        } catch (Throwable $e) {
            File::deleteDirectory($tmp);
            if ($temporary) {
                @unlink($zip);
            }

            throw $e instanceof BackupFailed ? $e : new BackupFailed($e->getMessage(), previous: $e);
        }

        $maintenanceWas = (bool) setting('system.maintenance.enabled', false);
        settings()->set('system.maintenance.enabled', true);
        $safetyRecord = null;
        $history = $this->historySnapshot();

        try {
            if ($safety) {
                $safetyRecord = $this->run($database && $files ? 'full' : ($database ? 'database' : 'files'), [Disks::LOCAL], 'pre-restore', 'before restore #'.$record->id, $userId);
                $history = $this->historySnapshot();
            }
            if ($database) {
                $this->restoreDatabase($tmp.'/'.Archive::DATABASE, (string) ($manifest['method'] ?? 'php'));
                $this->restoreHistory($history);
            }
            if ($files) {
                $this->restoreFiles($tmp.'/files');
            }
            if ($migrate && $database) {
                Artisan::call('migrate', ['--force' => true]);
            }
            Artisan::call('optimize:clear');
            settings()->set('system.maintenance.enabled', $maintenanceWas);
            Audit::record('backup.restored', log: 'backup', properties: ['backup' => $record->id, 'database' => $database, 'files' => $files], causer: $userId);
        } catch (Throwable $e) {
            report($e);
            $message = __('backup::backup.errors.restore_failed', ['reason' => $e->getMessage()]);
            if ($safetyRecord !== null) {
                try {
                    $this->restore($safetyRecord, $database, $files, null, safety: false, migrate: false);
                    $message = __('backup::backup.errors.restore_rolled_back', ['reason' => $e->getMessage()]);
                } catch (Throwable $inner) {
                    report($inner);
                }
            }
            try {
                settings()->set('system.maintenance.enabled', $maintenanceWas);
            } catch (Throwable) {
                // settings table may be gone
            }

            throw new BackupFailed($message, previous: $e);
        } finally {
            File::deleteDirectory($tmp);
            if ($temporary) {
                @unlink($zip);
            }
        }
    }

    private function restoreDatabase(string $sql, string $method): void
    {
        $db = DB::connection();
        $first = (string) fgets($handle = fopen($sql, 'rb') ?: throw new BackupFailed(__('backup::backup.errors.zip_read')));
        fclose($handle);

        if (str_starts_with($first, PhpDumper::HEADER)) {
            PhpDumper::restore($db, $sql);

            return;
        }
        $native = new NativeDumper($db);
        if ($method !== 'native' || $native->restoreBinary() === null) {
            throw new BackupFailed(__('backup::backup.errors.needs_client'));
        }
        $schema = Schema::connection($db->getName());
        $schema->disableForeignKeyConstraints();
        $schema->dropAllTables();
        $schema->enableForeignKeyConstraints();
        $native->restore($sql);
        DB::purge();
    }

    /** Replace each backed-up folder with its copy from the backup. */
    private function restoreFiles(string $extracted): void
    {
        $root = rtrim(base_path(), '/');
        foreach ((array) config('dk-backup.paths', ['storage/app']) as $path) {
            $path = trim((string) $path, '/');
            $source = $extracted.'/'.$path;
            if (! is_dir($source)) {
                continue;
            }
            $target = $root.'/'.$path;
            $old = $target.'.dk-old-'.Str::random(6);
            if (is_dir($target) && ! @rename($target, $old)) {
                throw new BackupFailed(__('backup::backup.errors.files', ['path' => $path]));
            }
            if (! @rename($source, $target)) {
                if (is_dir($old)) {
                    @rename($old, $target);
                }

                throw new BackupFailed(__('backup::backup.errors.files', ['path' => $path]));
            }
            // Excluded folders (e.g. temporary uploads) keep living in the new tree.
            foreach ((array) config('dk-backup.exclude', []) as $skip) {
                $skip = trim((string) $skip, '/');
                if (str_starts_with($skip, $path.'/') && file_exists($oldSkip = $old.substr($skip, strlen($path)))) {
                    File::ensureDirectoryExists(dirname($root.'/'.$skip));
                    @rename($oldSkip, $root.'/'.$skip);
                }
            }
            File::deleteDirectory($old);
        }
    }

    /** @return list<array<string, mixed>> */
    private function historySnapshot(): array
    {
        try {
            return BackupRecord::query()->orderBy('id')->get()->map(fn (BackupRecord $r) => $r->getAttributes())->values()->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * The history describes files that still exist, so it survives a database restore.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function restoreHistory(array $rows): void
    {
        if (! Schema::hasTable('dk_backups')) {
            Artisan::call('migrate', ['--force' => true]);
        }
        $columns = Schema::getColumnListing('dk_backups');
        DB::table('dk_backups')->delete();
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('dk_backups')->insert(array_map(fn (array $row) => array_intersect_key($row, array_flip($columns)), $chunk));
        }
    }

    // ---------------------------------------------------------------- helpers

    public function lastSuccess(): ?BackupRecord
    {
        return BackupRecord::query()->where('status', 'success')->whereIn('trigger', ['manual', 'scheduled', 'pre-update', 'pre-restore'])->latest('id')->first();
    }

    public function notifyAdmins(object $notification): void
    {
        try {
            $admins = (new (Users::model()))->newQuery()
                ->whereHas('roles', fn ($q) => $q->where('name', PermissionRegistry::SUPER_ADMIN))->get();
            Notification::send($admins, $notification);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function tmpDir(string $name): string
    {
        $dir = storage_path('framework/dk-backup/'.$name);
        File::deleteDirectory($dir);
        File::ensureDirectoryExists($dir);

        return $dir;
    }
}
