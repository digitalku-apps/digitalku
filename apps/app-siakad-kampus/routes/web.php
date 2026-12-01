<?php

use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::view('/', 'theme::pages.home')->name('home');
});
