<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => 'alpha-admin')->name('ping');
