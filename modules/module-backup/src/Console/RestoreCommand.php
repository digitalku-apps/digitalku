<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Console;

use Digitalku\Modules\Backup\BackupFailed;
use Digitalku\Modules\Backup\BackupManager;
use Digitalku\Modules\Backup\BackupRecord;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class RestoreCommand extends Command
{
    protected $signature = 'dk:backup:restore
        {id? : Backup id from dk:backup:list}
        {--file= : Restore a backup zip from a path instead}
        {--only= : database or files (default: everything in the backup)}
        {--password= : Password of an encrypted backup}
        {--confirm-name= : Institution name, to confirm without a prompt}';

    protected $description = 'Restore a backup (database and/or files)';

    public function handle(BackupManager $backups): int
    {
        try {
            $record = $this->record($backups);
            $name = (string) setting('general.identity.name');
            $given = $this->option('confirm-name');
            if (! is_string($given) || $given === '') {
                if (! $this->input->isInteractive()) {
                    $this->components->error(__('backup::backup.cli.confirm_needed'));

                    return self::FAILURE;
                }
                $this->components->warn(__('backup::backup.restore.warning'));
                $given = text(__('backup::backup.restore.type_name', ['name' => $name]));
            }
            if (! hash_equals($name, $given)) {
                $this->components->error(__('backup::backup.errors.name'));

                return self::FAILURE;
            }

            $pass = $this->option('password');
            if ($record->encrypted && ! is_string($pass)) {
                $pass = password(__('backup::backup.restore.password'));
            }
            $only = $this->option('only');
            $backups->restore($record, database: $only !== 'files', files: $only !== 'database', password: is_string($pass) ? $pass : null);
        } catch (BackupFailed $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info(__('backup::backup.messages.restored'));

        return self::SUCCESS;
    }

    private function record(BackupManager $backups): BackupRecord
    {
        $file = $this->option('file');
        if (is_string($file) && $file !== '') {
            if (! is_file($file)) {
                throw new BackupFailed(__('backup::backup.errors.not_available'));
            }
            $copy = tempnam(sys_get_temp_dir(), 'dkb').'.zip';
            copy($file, $copy);

            return $backups->storeUpload(new UploadedFile($copy, basename($file), test: true));
        }

        return BackupRecord::query()->findOrFail((int) $this->argument('id'));
    }
}
