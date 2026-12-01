<?php

use Digitalku\Core\Http\Controllers\CommandPaletteController;
use Digitalku\Core\Http\Controllers\DashboardController;
use Digitalku\Core\Http\Controllers\ImpersonateController;
use Digitalku\Core\Http\Controllers\LogDownloadController;
use Digitalku\Core\Http\Controllers\Profile\SecurityController;
use Digitalku\Core\Http\Controllers\Profile\ThemeModeController;
use Digitalku\Core\Http\Controllers\Theme\ThemePreviewController;
use Digitalku\Core\Http\Controllers\UiDemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::view('users', 'dk::admin.users.index')->middleware('can:core.users.view')->name('users.index');
Route::view('audit', 'dk::admin.audit.index')->middleware('can:core.audit.view')->name('audit.index');
Route::view('translations', 'dk::admin.translations.index')->middleware('can:core.translations.view')->name('translations.index');
Route::view('roles', 'dk::admin.roles.index')->middleware('can:core.roles.view')->name('roles.index');
Route::view('modules', 'dk::admin.modules.index')->middleware('can:core.modules.view')->name('modules.index');
Route::view('settings', 'dk::admin.settings.index')->name('settings');
Route::post('theme/preview/{theme}', [ThemePreviewController::class, 'start'])->name('theme.preview');
Route::post('theme/preview-stop', [ThemePreviewController::class, 'stop'])->name('theme.preview.stop');
Route::view('health', 'dk::admin.health.index')->middleware('can:core.health.view')->name('health');
Route::view('about', 'dk::admin.about.index')->name('about');
Route::middleware('can:core.logs.view')->group(function () {
    Route::view('logs', 'dk::admin.logs.index')->name('logs.index');
    Route::get('logs/{file}/download', LogDownloadController::class)->where('file', '[A-Za-z0-9._-]+')->name('logs.download');
});
Route::post('impersonate/stop', ImpersonateController::class)->name('impersonate.stop');
Route::view('notifications', 'dk::admin.notifications.index')->name('notifications.index');
Route::view('mail-log', 'dk::admin.mail-log.index')->middleware('can:core.settings.email')->name('mail-log.index');
Route::get('command-palette', CommandPaletteController::class)->middleware('throttle:120,1')->name('command-palette');

Route::view('profile', 'dk::admin.profile.index')->name('profile');
Route::post('preferences/theme', ThemeModeController::class)->middleware('throttle:60,1')->name('preferences.theme');
Route::middleware('dk.password.confirm')->prefix('profile/security')->name('profile.security')->group(function () {
    Route::get('/', [SecurityController::class, 'show']);
    Route::put('password', [SecurityController::class, 'updatePassword'])->name('.password');
    Route::post('recovery-codes', [SecurityController::class, 'regenerateRecoveryCodes'])->name('.recovery-codes');
    Route::delete('two-factor', [SecurityController::class, 'disableTwoFactor'])->name('.two-factor.disable');
    Route::delete('sessions', [SecurityController::class, 'logoutOtherSessions'])->name('.sessions.destroy');
});

if (app()->environment('local')) {
    Route::get('dev/ui', UiDemoController::class)->name('dev.ui');
}
