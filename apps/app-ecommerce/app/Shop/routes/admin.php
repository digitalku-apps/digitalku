<?php

use App\Shop\Katalog\Models\Product;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Http\PesananController;
use App\Shop\Pesanan\Models\Order;
use Digitalku\Modules\ImportExport\Files\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

foreach (['produk', 'kategori', 'merek', 'atribut'] as $master) {
    Route::view($master, 'shop::admin.master', ['master' => $master])
        ->middleware("can:shop.{$master}.view")->name($master);
}

Route::get('produk/{produk}', fn (int $produk) => view('shop::admin.produk', ['product' => Product::query()->findOrFail($produk)]))
    ->whereNumber('produk')->middleware('can:shop.produk.view')->name('produk.show');

Route::view('stok', 'shop::admin.stok')->middleware('can:shop.stok.view')->name('stok');
Route::view('stok/riwayat', 'shop::admin.mutasi')->middleware('can:shop.stok.view')->name('stok.riwayat');

// Cashier (spec 30 §11): full-screen POS and thermal receipts.
Route::view('kasir', 'shop::kasir.index')->middleware('can:shop.pos.use')->name('kasir');
Route::get('kasir/struk/{order}', fn (Request $request, int $order) => view('shop::kasir.struk', [
    'o' => Order::query()->with(['items', 'payments', 'returns', 'user', 'customer'])->where('kanal', Order::KASIR)->findOrFail($order),
    'kop' => app(Pdf::class)->letterhead(),
    'cetak' => $request->boolean('cetak'),
]))->whereNumber('order')->middleware('can:shop.pos.use')->name('kasir.struk');

Route::view('laporan', 'shop::admin.laporan')->middleware('can:shop.laporan.view')->name('laporan');

Route::view('kupon', 'shop::admin.kupon')->middleware('can:shop.kupon.view')->name('kupon');

Route::view('pelanggan', 'shop::admin.pelanggan')->middleware('can:shop.pelanggan.view')->name('pelanggan');
Route::get('pelanggan/{pelanggan}', fn (int $pelanggan) => view('shop::admin.pelanggan-detail', ['customer' => Customer::withTrashed()->findOrFail($pelanggan)]))
    ->whereNumber('pelanggan')->middleware('can:shop.pelanggan.view')->name('pelanggan.show');

Route::view('pesanan', 'shop::admin.pesanan')->middleware('can:shop.pesanan.view')->name('pesanan');
Route::get('pesanan/{pesanan}', fn (int $pesanan) => view('shop::admin.pesanan-detail', ['order' => Order::query()->findOrFail($pesanan)]))
    ->whereNumber('pesanan')->middleware('can:shop.pesanan.view')->name('pesanan.show');
Route::get('pesanan/{pesanan}/invoice', fn (int $pesanan) => PesananController::pdf(Order::query()->findOrFail($pesanan)))
    ->whereNumber('pesanan')->middleware('can:shop.pesanan.view')->name('pesanan.invoice');
