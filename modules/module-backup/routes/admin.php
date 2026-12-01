<?php

use Digitalku\Modules\Backup\Http\Controllers\BackupController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'backup::index')->middleware('can:backup.backups.view')->name('index');
Route::post('run', [BackupController::class, 'run'])->middleware(['can:backup.backups.create', 'throttle:6,1'])->name('run');
Route::get('{backup}/download', [BackupController::class, 'download'])->middleware('can:backup.backups.download')->whereNumber('backup')->name('download');
Route::post('upload', [BackupController::class, 'upload'])->middleware('can:backup.backups.restore')->name('upload');
Route::post('{backup}/restore', [BackupController::class, 'restore'])->middleware('can:backup.backups.restore')->whereNumber('backup')->name('restore');
