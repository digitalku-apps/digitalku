<?php

use App\Shop\Situs\TokoController;
use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::get('/', [TokoController::class, 'beranda'])->name('home');
});
