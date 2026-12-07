<?php

use App\News\Situs\BerandaController;
use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::get('/', [BerandaController::class, 'index'])->name('home');
});
