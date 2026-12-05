<?php

use App\Shop\Keranjang\Http\KeranjangController;
use App\Shop\Pelanggan\Http\AkunController;
use App\Shop\Pelanggan\Http\AuthController;
use App\Shop\Pesanan\Http\CheckoutController;
use App\Shop\Pesanan\Http\PesananController;
use App\Shop\Situs\KatalogController;
use App\Shop\Situs\TokoController;
use App\Shop\Unduhan\Http\UnduhanController;
use App\Shop\Wishlist\Http\WishlistController;
use Illuminate\Support\Facades\Route;

Route::dkLocalized(function () {
    Route::get('/', [TokoController::class, 'beranda'])->name('home');

    Route::get('produk', [KatalogController::class, 'index'])->name('produk');
    Route::get('produk/{slug}', [KatalogController::class, 'show'])->where('slug', '[A-Za-z0-9-]+')->name('produk.lihat');
    Route::get('kategori/{slug}', [KatalogController::class, 'index'])->where('slug', '[A-Za-z0-9-]+')->name('kategori');

    Route::get('keranjang', [KeranjangController::class, 'index'])->name('keranjang');
    Route::post('keranjang', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');
    Route::put('keranjang', [KeranjangController::class, 'ubah'])->name('keranjang.ubah');
    Route::delete('keranjang/{variant}', [KeranjangController::class, 'hapus'])->whereNumber('variant')->name('keranjang.hapus');

    Route::get('checkout', [CheckoutController::class, 'form'])->name('checkout');
    Route::post('checkout', [CheckoutController::class, 'kirim'])->name('checkout.kirim');

    // Order pages by secret link (guests and customers alike).
    Route::get('cek-pesanan', [PesananController::class, 'cek'])->name('pesanan.cek');
    Route::post('cek-pesanan', [PesananController::class, 'cekKirim'])->name('pesanan.cek.kirim');
    Route::prefix('pesanan/{token}')->where(['token' => '[A-Za-z0-9]{40,64}'])->name('pesanan.')->group(function () {
        Route::get('/', [PesananController::class, 'lihat'])->name('lihat');
        Route::post('bukti', [PesananController::class, 'bukti'])->middleware('throttle:10,1')->name('bukti');
        Route::post('batal', [PesananController::class, 'batal'])->name('batal');
        Route::post('bayar', [PesananController::class, 'bayar'])->middleware('throttle:20,1')->name('bayar');
        Route::get('invoice', [PesananController::class, 'invoice'])->name('invoice');
    });

    // Digital downloads: secret link per paid order item (spec 30 §4).
    Route::get('unduh/{token}', [UnduhanController::class, 'ambil'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:30,1')->name('unduh');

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
            Route::get('pesanan', [AkunController::class, 'pesanan'])->name('pesanan');
            Route::get('alamat', [AkunController::class, 'alamatIndex'])->name('alamat');
            Route::post('alamat', [AkunController::class, 'alamatSimpan'])->name('alamat.simpan');
            Route::put('alamat/{alamat}', [AkunController::class, 'alamatUbah'])->whereNumber('alamat')->name('alamat.ubah');
            Route::post('alamat/{alamat}/utama', [AkunController::class, 'alamatUtama'])->whereNumber('alamat')->name('alamat.utama');
            Route::delete('alamat/{alamat}', [AkunController::class, 'alamatHapus'])->whereNumber('alamat')->name('alamat.hapus');
            Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist');
            Route::post('wishlist/{produk}', [WishlistController::class, 'ubah'])->whereNumber('produk')->middleware('throttle:60,1')->name('wishlist.ubah');
            Route::get('unduhan', [UnduhanController::class, 'index'])->name('unduhan');
        });
    });

    Route::get('akun', [AkunController::class, 'index'])->middleware('shop.pelanggan:terverifikasi')->name('akun');
});
