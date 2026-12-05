<?php

use App\Shop\Katalog\Models\Product;
use Illuminate\Support\Facades\Route;

foreach (['produk', 'kategori', 'merek', 'atribut'] as $master) {
    Route::view($master, 'shop::admin.master', ['master' => $master])
        ->middleware("can:shop.{$master}.view")->name($master);
}

Route::get('produk/{produk}', fn (int $produk) => view('shop::admin.produk', ['product' => Product::query()->findOrFail($produk)]))
    ->whereNumber('produk')->middleware('can:shop.produk.view')->name('produk.show');

Route::view('stok', 'shop::admin.stok')->middleware('can:shop.stok.view')->name('stok');
Route::view('stok/riwayat', 'shop::admin.mutasi')->middleware('can:shop.stok.view')->name('stok.riwayat');

Route::view('pelanggan', 'shop::admin.pelanggan')->middleware('can:shop.pelanggan.view')->name('pelanggan');
