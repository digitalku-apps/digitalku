<?php

use Digitalku\Modules\Backup\Archive;
use Digitalku\Modules\Backup\BackupFailed;
use Digitalku\Modules\Backup\BackupManager;
use Digitalku\Modules\Backup\BackupRecord;
use Digitalku\Modules\Backup\Disks;
use Digitalku\Modules\Backup\Notifications\BackupFailedNotification;
use Digitalku\Modules\Backup\Tests\Fixtures\User;
use Digitalku\Modules\Updater\Contracts\BackupDriver;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;

function backups(): BackupManager
{
    return app(BackupManager::class);
}

it('makes a full backup with a manifest', function () {
    makeUser('alice');
    $record = backups()->run('full');

    expect($record->status)->toBe('success')
        ->and($record->method)->toBe(backups()->dumpMethod())
        ->and($record->disks)->toBe(['local'])
        ->and($record->manifest['app'])->toBe(['name' => 'app-test', 'version' => '1.0.0'])
        ->and($record->manifest['files'])->toBe(1);
    $zip = Archive::open(Disks::localPath().'/'.$record->path);
    expect($zip->locateName('database.sql'))->not->toBeFalse()
        ->and($zip->getFromName('files/storage/app/private/report.txt'))->toBe('original')
        ->and($zip->locateName('env/.env'))->toBeFalse();
    $zip->close();
    expect(hash_file('sha256', Disks::localPath().'/'.$record->path))->toBe($record->checksum);
    $this->assertDatabaseHas('dk_audit_log', ['event' => 'backup.created']);
    $this->artisan('dk:backup:list')->assertSuccessful()->expectsOutputToContain($record->path);
});

it('restores the database and files, keeping the backup history', function () {
    makeUser('alice');
    $record = backups()->run('full');

    makeUser('bob');
    File::put(storage_path('app/private/report.txt'), 'changed');
    File::put(storage_path('app/private/new.txt'), 'new');

    backups()->restore($record);

    expect(User::query()->pluck('username')->all())->toBe(['alice'])
        ->and(file_get_contents(storage_path('app/private/report.txt')))->toBe('original')
        ->and(is_file(storage_path('app/private/new.txt')))->toBeFalse()
        ->and(BackupRecord::query()->pluck('trigger')->all())->toBe(['manual', 'pre-restore'])
        ->and(setting('system.maintenance.enabled', false))->toBeFalse();
    $this->assertDatabaseHas('dk_audit_log', ['event' => 'backup.restored']);
});

it('encrypts backups with a password', function () {
    settings()->setMany(['system.backup.encrypt' => true, 'system.backup.password' => 'rahasia-123']);
    $record = backups()->run('database');
    expect($record->encrypted)->toBeTrue()
        ->and(Archive::encrypted(Disks::localPath().'/'.$record->path))->toBeTrue();

    expect(fn () => backups()->restore($record))->toThrow(BackupFailed::class, __('backup::backup.errors.password'));
    expect(fn () => backups()->restore($record, password: 'salah'))->toThrow(BackupFailed::class);
    backups()->restore($record, password: 'rahasia-123', safety: false);
    expect(BackupRecord::query()->count())->toBe(1);
});

it('refuses backups from a newer version or another app', function () {
    $record = backups()->run('database');
    File::put(base_path('app.json'), json_encode(['name' => 'app-test', 'version' => '0.9.0']));
    expect(fn () => backups()->restore($record))->toThrow(BackupFailed::class, '1.0.0');

    File::put(base_path('app.json'), json_encode(['name' => 'app-other', 'version' => '1.0.0']));
    expect(fn () => backups()->restore($record))->toThrow(BackupFailed::class, 'app-test');
});

it('detects a modified backup file', function () {
    $record = backups()->run('database');
    file_put_contents(Disks::localPath().'/'.$record->path, 'x', FILE_APPEND);

    expect(fn () => backups()->restore($record))->toThrow(BackupFailed::class, __('backup::backup.errors.checksum'));
});

it('keeps only the newest backups per destination', function () {
    settings()->set('system.backup.keep', 2);
    $first = backups()->run('database');
    backups()->run('database');
    backups()->run('database');

    expect(BackupRecord::query()->count())->toBe(2)
        ->and(BackupRecord::query()->find($first->id))->toBeNull()
        ->and(is_file(Disks::localPath().'/'.$first->path))->toBeFalse();
});

it('records failures and notifies super admins', function () {
    Notification::fake();
    $admin = makeUser('root', superAdmin: true);

    expect(fn () => backups()->run('database', ['dk-remote']))->toThrow(BackupFailed::class);

    expect(BackupRecord::query()->first()->status)->toBe('failed');
    Notification::assertSentTo($admin, BackupFailedNotification::class);
});

it('adds uploaded backups to the history', function () {
    $record = backups()->run('full');
    $copy = sys_get_temp_dir().'/dk-upload-'.getmypid().'.zip';
    copy(Disks::localPath().'/'.$record->path, $copy);

    $uploaded = backups()->storeUpload(new UploadedFile($copy, 'lama.zip', test: true));

    expect($uploaded->trigger)->toBe('upload')
        ->and($uploaded->type)->toBe('full')
        ->and($uploaded->note)->toBe('lama.zip');
    backups()->restore($uploaded, files: false, safety: false);

    $bad = sys_get_temp_dir().'/dk-bad-'.getmypid().'.zip';
    file_put_contents($bad, 'not a zip');
    expect(fn () => backups()->storeUpload(new UploadedFile($bad, 'bad.zip', test: true)))->toThrow(BackupFailed::class);
    File::delete($bad);
});

it('backs up before updates through the updater contract', function () {
    makeUser('alice');
    $driver = app(BackupDriver::class);
    $id = $driver->backup('pre-update');
    makeUser('bob');

    $driver->restoreDatabase($id);

    expect(BackupRecord::query()->find((int) $id)->trigger)->toBe('pre-update')
        ->and(User::query()->count())->toBe(1);
});

it('schedules the backup from settings', function () {
    settings()->setMany(['system.backup.frequency' => 'daily', 'system.backup.time' => '02:30']);
    $this->app->forgetInstance(Schedule::class);

    $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains((string) $e->command, 'dk:backup:run --scheduled'));

    expect($event?->expression)->toBe('30 2 * * *');
});
