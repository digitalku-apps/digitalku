<?php

use App\Shop\Katalog\Models\Product;
use App\Shop\Pesanan\Http\PesananController;
use App\Shop\Pesanan\Models\Order;
use Illuminate\Support\Facades\Route;

foreach (['produk', 'kategori', 'merek', 'atribut'] as $master) {
    Route::view($master, 'shop::admin.master', ['master' => $master])
        ->middleware("can:shop.{$master}.view")->name($master);
}

Route::get('produk/{produk}', fn (int $produk) => view('shop::admin.produk', ['product' => Product::query()->findOrFail($produk)]))
    ->whereNumber('produk')->middleware('can:shop.produk.view')->name('produk.show');

Route::view('stok', 'shop::admin.stok')->middleware('can:shop.stok.view')->name('stok');
Route::view('stok/riwayat', 'shop::admin.mutasi')->middleware('can:shop.stok.view')->name('stok.riwayat');

Route::view('kupon', 'shop::admin.kupon')->middleware('can:shop.kupon.view')->name('kupon');

Route::view('pelanggan', 'shop::admin.pelanggan')->middleware('can:shop.pelanggan.view')->name('pelanggan');

Route::view('pesanan', 'shop::admin.pesanan')->middleware('can:shop.pesanan.view')->name('pesanan');
Route::get('pesanan/{pesanan}', fn (int $pesanan) => view('shop::admin.pesanan-detail', ['order' => Order::query()->findOrFail($pesanan)]))
    ->whereNumber('pesanan')->middleware('can:shop.pesanan.view')->name('pesanan.show');
Route::get('pesanan/{pesanan}/invoice', fn (int $pesanan) => PesananController::pdf(Order::query()->findOrFail($pesanan)))
    ->whereNumber('pesanan')->middleware('can:shop.pesanan.view')->name('pesanan.invoice');
