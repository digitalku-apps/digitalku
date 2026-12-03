<?php

use App\Siakad\Situs\SitusController;
use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::get('/', [SitusController::class, 'beranda'])->name('home');
    Route::get('pengumuman', [SitusController::class, 'pengumuman'])->name('situs.pengumuman');
    Route::get('pengumuman/{pengumuman}', [SitusController::class, 'baca'])->whereNumber('pengumuman')->name('situs.pengumuman.baca');
});
