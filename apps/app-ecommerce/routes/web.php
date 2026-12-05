<?php

use App\Shop\Pelanggan\Http\AkunController;
use App\Shop\Pelanggan\Http\AuthController;
use App\Shop\Situs\TokoController;
use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::get('/', [TokoController::class, 'beranda'])->name('home');

    // Customer accounts (spec 30 §6): guard "customer", separate from admin users.
    Route::prefix('akun')->name('akun.')->group(function () {
        Route::middleware('shop.pelanggan:tamu')->group(function () {
            Route::get('masuk', [AuthController::class, 'masuk'])->name('masuk');
            Route::post('masuk', [AuthController::class, 'prosesMasuk'])->name('masuk.kirim');
            Route::get('daftar', [AuthController::class, 'daftar'])->name('daftar');
            Route::post('daftar', [AuthController::class, 'prosesDaftar'])->name('daftar.kirim');
            Route::get('lupa-password', [AuthController::class, 'lupa'])->name('lupa');
            Route::post('lupa-password', [AuthController::class, 'kirimLupa'])->name('lupa.kirim');
            Route::get('reset-password/{token}', [AuthController::class, 'reset'])->name('reset');
            Route::post('reset-password', [AuthController::class, 'simpanReset'])->name('reset.kirim');
        });

        Route::get('verifikasi/{id}/{hash}', [AuthController::class, 'cekVerifikasi'])
            ->whereNumber('id')->middleware(['signed', 'throttle:6,1'])->name('verifikasi.cek');

        Route::middleware('shop.pelanggan:masuk')->group(function () {
            Route::post('keluar', [AuthController::class, 'keluar'])->name('keluar');
            Route::get('verifikasi', [AuthController::class, 'verifikasi'])->name('verifikasi');
            Route::post('verifikasi', [AuthController::class, 'kirimUlang'])->middleware('throttle:6,1')->name('verifikasi.kirim');
        });

        Route::middleware('shop.pelanggan:terverifikasi')->group(function () {
            Route::put('profil', [AkunController::class, 'profil'])->name('profil');
            Route::put('password', [AkunController::class, 'password'])->name('password');
            Route::delete('/', [AkunController::class, 'hapus'])->name('hapus');
            Route::get('alamat', [AkunController::class, 'alamatIndex'])->name('alamat');
            Route::post('alamat', [AkunController::class, 'alamatSimpan'])->name('alamat.simpan');
            Route::put('alamat/{alamat}', [AkunController::class, 'alamatUbah'])->whereNumber('alamat')->name('alamat.ubah');
            Route::post('alamat/{alamat}/utama', [AkunController::class, 'alamatUtama'])->whereNumber('alamat')->name('alamat.utama');
            Route::delete('alamat/{alamat}', [AkunController::class, 'alamatHapus'])->whereNumber('alamat')->name('alamat.hapus');
        });
    });

    Route::get('akun', [AkunController::class, 'index'])->middleware('shop.pelanggan:terverifikasi')->name('akun');
});
