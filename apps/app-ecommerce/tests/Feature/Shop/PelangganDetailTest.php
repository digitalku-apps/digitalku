<?php

use App\Shop\Keranjang\Baris;
use App\Shop\Pelanggan\Livewire\PelangganDetail;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pengiriman\OngkirSederhana;
use App\Shop\Pesanan\Pengiriman\PenyediaOngkir;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Wishlist\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->bind(PenyediaOngkir::class, OngkirSederhana::class);
    $this->app->forgetInstance(Pesanan::class);
    settings()->set('toko.pembayaran.rekening', 'BCA 123');
});

it('shows a customer page with spending, orders, addresses and wishlist', function () {
    $c = pelanggan(['nama' => 'Rina Kartika']);
    $c->addresses()->create(alamatInput(['label' => 'Rumah']) + ['utama' => true]);
    $kaos = produk('Kaos Polos', 50000, 10);
    Wishlist::query()->create(['customer_id' => $c->id, 'product_id' => $kaos->id]);
    $pesan = fn (int $qty) => app(Pesanan::class)->buat(collect([new Baris($kaos->variants()->first(), $qty)]),
        ['nama' => $c->nama, 'email' => $c->email, 'telepon' => '0812', 'alamat' => alamatInput(), 'pengiriman' => 'flat', 'metode_bayar' => 'transfer'], $c);
    $dibayar = $pesan(2);
    app(Pesanan::class)->ubahStatus($dibayar, Order::DIBAYAR); // 100.000 + 15.000
    $belum = $pesan(1);                                        // unpaid: not in the total

    $this->actingAs(shopUser('cs'));
    $this->get('/admin/shop/pelanggan')->assertOk()->assertSee('data-shop-pelanggan-link', false)->assertSee('/admin/shop/pelanggan/'.$c->id, false);
    $this->get('/admin/shop/pelanggan/'.$c->id)->assertOk()
        ->assertSee('Rina Kartika')->assertSee('Rp 115.000')->assertSee($dibayar->nomor)->assertSee($belum->nomor)
        ->assertSee('Rumah')->assertSee('data-shop-pelanggan-wishlist="'.$kaos->id.'"', false)
        ->assertDontSee('data-shop-nonaktifkan', false) // cs may view, not change
        ->assertSee(helpMark('pelanggan.help.summary'), false);
    $this->get('/admin/shop/pesanan/'.$dibayar->id)->assertSee('/admin/shop/pelanggan/'.$c->id, false);
    $this->get('/admin/shop/pelanggan/999')->assertNotFound();
});

it('lets staff with update rights (de)activate the customer, and refuses others', function () {
    $c = pelanggan();

    $this->actingAs(shopUser('cs'));
    Livewire::test(PelangganDetail::class, ['customerId' => $c->id])->call('setAktif', false)->assertForbidden();

    $this->actingAs(shopUser('manajer-toko'));
    Livewire::test(PelangganDetail::class, ['customerId' => $c->id])->assertSee('data-shop-nonaktifkan', false)
        ->call('setAktif', false)->assertSee('data-shop-aktifkan', false);
    expect($c->fresh()->aktif)->toBeFalse();

    $this->actingAs(shopUser('kasir'));
    $this->get('/admin/shop/pelanggan/'.$c->id)->assertForbidden();
});
