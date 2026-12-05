<?php

use App\Shop\Katalog\Models\Product;
use App\Shop\Keranjang\Baris;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Unduhan\Models\Download;
use App\Shop\Wishlist\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    settings()->set('toko.pembayaran.rekening', 'BCA 123');
    Storage::fake(Product::DIGITAL_DISK);
});

/** Digital product with a private file, a download limit and a download period. */
function ebook(int $batas = 2, ?int $hari = 7): Product
{
    $p = produk('E-book Resep', 25000, 0, Product::DIGITAL);
    Storage::disk(Product::DIGITAL_DISK)->put('toko/digital/resep.pdf', '%PDF-1.4 demo');
    $p->forceFill(['file_digital' => 'toko/digital/resep.pdf', 'batas_unduh' => $batas, 'masa_unduh_hari' => $hari])->save();

    return $p;
}

function pesananDigital(Product $p, $customer = null): Order
{
    return app(Pesanan::class)->buat(collect([new Baris($p->variants()->first(), 1)]),
        ['nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '0812345678', 'metode_bayar' => 'transfer'], $customer);
}

it('gives a download link only after payment and counts it against the limit', function () {
    $order = pesananDigital(ebook(batas: 2));

    $this->get($order->url())->assertOk()->assertDontSee('data-unduh-link', false);
    expect(Download::query()->count())->toBe(0);

    app(Pesanan::class)->ubahStatus($order, Order::DIBAYAR); // digital only: goes straight to "selesai"
    $this->get($order->url())->assertOk()->assertSee('data-unduh-link', false)->assertSee('E-book Resep');
    $d = Download::query()->sole();
    expect($d->batas)->toBe(2)->and($d->kedaluwarsa_at->isFuture())->toBeTrue();

    $this->get('/unduh/'.$d->token)->assertOk()->assertDownload('e-book-resep.pdf');
    $this->get('/unduh/'.$d->token)->assertOk();
    $this->get('/unduh/'.$d->token)->assertStatus(410);
    expect($d->fresh()->jumlah)->toBe(2);
    $this->get('/unduh/'.str_repeat('a', 64))->assertNotFound();
});

it('stops downloads when the link expires or the order is returned', function () {
    $order = pesananDigital(ebook(batas: 10, hari: 3));
    app(Pesanan::class)->ubahStatus($order, Order::DIBAYAR);
    $this->get($order->url());
    $d = Download::query()->sole();

    $this->travel(4)->days();
    $this->get('/unduh/'.$d->token)->assertStatus(410);
    $this->travelBack();

    $this->get('/unduh/'.$d->token)->assertOk();
    app(Pesanan::class)->ubahStatus($order->fresh(), Order::DIKEMBALIKAN);
    $this->get('/unduh/'.$d->token)->assertForbidden();
    $this->get($order->url())->assertSee('data-unduh="dicabut"', false)->assertDontSee('data-unduh-link', false);
});

it('lists the customer\'s downloads on the account page, and only theirs', function () {
    $rina = pelanggan();
    $budi = pelanggan();
    $order = pesananDigital(ebook(), $rina);
    app(Pesanan::class)->ubahStatus($order, Order::DIBAYAR); // never opened the order page

    $this->actingAs($rina, 'customer')->get('/akun/unduhan')->assertOk()->assertSee('E-book Resep')->assertSee('data-unduh-link', false)->assertSee($order->nomor);
    $this->actingAs($budi, 'customer')->get('/akun/unduhan')->assertOk()->assertDontSee('E-book Resep')->assertSee('data-unduhan-kosong', false);
    auth('customer')->logout();
    $this->get('/akun/unduhan')->assertRedirect();
});

it('saves products to the wishlist, toggles them off, and keeps lists per customer', function () {
    $rina = pelanggan();
    $kaos = produk('Kaos Polos', 50000, 5);
    $draf = produk('Kaos Draf', 50000, 5);
    $draf->update(['status' => 'draf']);

    $this->get('/produk/'.$kaos->slug)->assertSee('data-wishlist-masuk', false);
    $this->post('/akun/wishlist/'.$kaos->id)->assertRedirect();
    expect(Wishlist::query()->count())->toBe(0);

    $this->actingAs($rina, 'customer');
    $this->get('/produk/'.$kaos->slug)->assertSee('data-wishlist-form', false)->assertSee(__('shop::shop.wishlist.simpan'));
    $this->post('/akun/wishlist/'.$kaos->id)->assertRedirect()->assertSessionHas('status');
    $this->post('/akun/wishlist/'.$draf->id)->assertNotFound();
    $this->get('/produk/'.$kaos->slug)->assertSee(__('shop::shop.wishlist.hapus'));
    $this->get('/akun/wishlist')->assertOk()->assertSee('data-wishlist="'.$kaos->id.'"', false);

    $this->actingAs(pelanggan(), 'customer')->get('/akun/wishlist')->assertSee('data-wishlist-kosong', false);

    $this->actingAs($rina, 'customer')->post('/akun/wishlist/'.$kaos->id);
    expect(Wishlist::query()->count())->toBe(0);
});

it('removes the wishlist when a customer deletes the account', function () {
    $rina = pelanggan();
    Wishlist::query()->create(['customer_id' => $rina->id, 'product_id' => produk('Topi', 30000, 2)->id]);
    $rina->anonimkan();
    expect(Wishlist::query()->count())->toBe(0);
});
