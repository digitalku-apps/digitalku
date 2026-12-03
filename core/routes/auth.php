<?php

use Digitalku\Core\Http\Controllers\Auth\ConfirmPasswordController;
use Digitalku\Core\Http\Controllers\Auth\ForcedPasswordChangeController;
use Digitalku\Core\Http\Controllers\Auth\LoginController;
use Digitalku\Core\Http\Controllers\Auth\PasswordResetController;
use Digitalku\Core\Http\Controllers\Auth\TwoFactorChallengeController;
use Digitalku\Core\Http\Controllers\Auth\TwoFactorSetupController;
use Digitalku\Core\Http\Controllers\BannerController;
use Digitalku\Core\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::post('locale', LocaleController::class)->middleware('throttle:30,1')->name('locale.update');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:30,1')->name('login.store');
    Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('2fa.challenge');
    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:30,1')->name('2fa.challenge.store');
    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
    Route::post('two-factor-challenge/resend', [TwoFactorChallengeController::class, 'resend'])->middleware('throttle:10,1')->name('2fa.challenge.resend');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('confirm-password', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.confirm.store');

    Route::get('change-password', [ForcedPasswordChangeController::class, 'show'])->name('password.change');
    Route::post('change-password', [ForcedPasswordChangeController::class, 'store'])->middleware('throttle:10,1')->name('password.change.store');

    Route::get('two-factor/setup', [TwoFactorSetupController::class, 'show'])->name('2fa.setup');
    Route::post('two-factor/setup/totp', [TwoFactorSetupController::class, 'confirmTotp'])->middleware('throttle:10,1')->name('2fa.setup.totp');
    Route::post('two-factor/setup/email', [TwoFactorSetupController::class, 'sendEmail'])->middleware('throttle:10,1')->name('2fa.setup.email');
    Route::post('two-factor/setup/email/confirm', [TwoFactorSetupController::class, 'confirmEmail'])->middleware('throttle:10,1')->name('2fa.setup.email.confirm');
    Route::get('two-factor/recovery-codes', [TwoFactorSetupController::class, 'recoveryCodes'])->name('2fa.recovery-codes');
    Route::post('banners/{key}/hide', [BannerController::class, 'hide'])->where('key', '[a-z0-9_-]+')->name('banners.hide');
});
