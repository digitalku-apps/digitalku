<?php

use App\Siakad\Pengumuman\LampiranController;
use App\Siakad\Pmb\PmbController;
use App\Siakad\Situs\SitusController;
use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::get('/', [SitusController::class, 'beranda'])->name('home');
    Route::get('pengumuman', [SitusController::class, 'pengumuman'])->name('situs.pengumuman');
    Route::get('pengumuman/{pengumuman}', [SitusController::class, 'baca'])->whereNumber('pengumuman')->name('situs.pengumuman.baca');
    Route::get('halaman/{halaman}', [SitusController::class, 'halaman'])->where('halaman', '[a-z0-9-]+')->name('situs.halaman');
    Route::get('kontak', [SitusController::class, 'kontak'])->name('situs.kontak');
    Route::get('pmb', [PmbController::class, 'form'])->name('situs.pmb');
    Route::post('pmb', [PmbController::class, 'daftar'])->name('situs.pmb.daftar');
    Route::get('pmb/status', [PmbController::class, 'status'])->name('situs.pmb.status');
});

// Attachment link shared by the website, the dashboard and notifications (access checked in the controller).
Route::get('pengumuman/{pengumuman}/lampiran', LampiranController::class)->whereNumber('pengumuman')->name('situs.pengumuman.lampiran');
