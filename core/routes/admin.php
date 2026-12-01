<?php

use Digitalku\Core\Http\Controllers\CommandPaletteController;
use Digitalku\Core\Http\Controllers\DashboardController;
use Digitalku\Core\Http\Controllers\Profile\SecurityController;
use Digitalku\Core\Http\Controllers\UiDemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::view('users', 'dk::admin.users.index')->middleware('can:core.users.view')->name('users.index');
Route::get('command-palette', CommandPaletteController::class)->middleware('throttle:120,1')->name('command-palette');

// Profile (full profile page arrives with user management, 1.8).
Route::redirect('profile', '/'.trim((string) config('dk.admin.prefix', 'admin'), '/').'/profile/security')->name('profile');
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
