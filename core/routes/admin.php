<?php

use Digitalku\Core\Http\Controllers\DashboardController;
use Digitalku\Core\Http\Controllers\UiDemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

if (app()->environment('local')) {
    Route::get('dev/ui', UiDemoController::class)->name('dev.ui');
}
