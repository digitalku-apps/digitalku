<?php

use App\Siakad\Pengumuman\LampiranController;
use App\Siakad\Situs\SitusController;
use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::get('/', [SitusController::class, 'beranda'])->name('home');
    Route::get('pengumuman', [SitusController::class, 'pengumuman'])->name('situs.pengumuman');
    Route::get('pengumuman/{pengumuman}', [SitusController::class, 'baca'])->whereNumber('pengumuman')->name('situs.pengumuman.baca');
});

// Attachment link shared by the website, the dashboard and notifications (access checked in the controller).
Route::get('pengumuman/{pengumuman}/lampiran', LampiranController::class)->whereNumber('pengumuman')->name('situs.pengumuman.lampiran');
