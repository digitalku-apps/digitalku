<?php

use App\Desa\Situs\BerandaController;
use App\Desa\Situs\ProfilController;
use Illuminate\Support\Facades\Route;

$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

Route::dkLocalized(function () use ($slug) {
    Route::get('/', [BerandaController::class, 'index'])->name('home');

    Route::get('profil', [ProfilController::class, 'profil'])->name('profil');
    Route::get('pemerintahan', [ProfilController::class, 'pemerintahan'])->name('pemerintahan');
    Route::get('lembaga', [ProfilController::class, 'lembaga'])->name('lembaga');
    Route::get('lembaga/{slug}', [ProfilController::class, 'lembagaShow'])->where('slug', $slug)->name('lembaga.show');
});
