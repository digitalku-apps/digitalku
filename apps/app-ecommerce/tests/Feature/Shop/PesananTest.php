<?php

use App\Shop\Katalog\Models\Variant;
use App\Shop\Pesanan\Livewire\PesananDetail;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\PaymentProof;
use App\Shop\Pesanan\Notifications\BuktiTransferMasuk;
use App\Shop\Pesanan\Notifications\PesananBaru;
use App\Shop\Pesanan\Notifications\StatusPesanan;
use App\Shop\Pesanan\Pengiriman\OngkirSederhana;
use App\Shop\Pesanan\Pengiriman\PenyediaOngkir;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Stok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // These tests cover the app's own simple rates; module-shipping has its own tests (PengirimanTest).
    $this->app->bind(PenyediaOngkir::class, OngkirSederhana::class);
    $this->app->forgetInstance(Pesanan::class);
    settings()->set('toko.pembayaran.rekening', "BCA 1234567890 a.n. Toko Contoh\nMandiri 987654 a.n. Toko Contoh");
    Storage::fake('local');
});

function varianDari($product): Variant
{
    return $product->variants()->firstOrFail();
}

function checkoutInput(array $override = []): array
{
    return $override + [
        'nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '081234567890', 'pengiriman' => 'flat', 'metode_bayar' => 'transfer',
        'alamat' => alamatInput(),
    ];
}

/** Places an order through the public pages and returns it. */
function pesanLewatSitus($test, array $produk, array $override = []): Order
{
    foreach ($produk as [$p, $qty]) {
        $test->post('/keranjang', ['variant_id' => varianDari($p)->id, 'qty' => $qty])->assertRedirect('/keranjang');
    }
    $test->post('/checkout', checkoutInput($override))->assertSessionHasNoErrors()->assertRedirect();

    return Order::query()->latest('id')->firstOrFail();
}

it('keeps a guest cart in the session, recalculates prices and refuses unavailable items', function () {
    $kaos = produk('Kaos', 50000, 5);
    $draf = produk('Draf', 10000, 5);
    $draf->update(['status' => 'draf']);

    $this->get('/produk')->assertOk()->assertSee('Kaos')->assertDontSee('Draf');
    $this->get('/produk/'.$kaos->slug)->assertOk()->assertSee('data-tambah-keranjang', false);

    $this->post('/keranjang', ['variant_id' => varianDari($kaos)->id, 'qty' => 2])->assertRedirect('/keranjang');
    $this->post('/keranjang', ['variant_id' => varianDari($draf)->id])->assertSessionHasErrors('variant_id');
    $this->post('/keranjang', ['variant_id' => varianDari($kaos)->id, 'qty' => 4])->assertSessionHasErrors('qty'); // 2 + 4 > 5

    varianDari($kaos)->update(['harga' => 45000]);
    $this->get('/keranjang')->assertOk()->assertSee('Rp 90.000')->assertSee('data-checkout', false);

    $id = varianDari($kaos)->id;
    $this->put('/keranjang', ['qty' => [$id => 3]])->assertRedirect('/keranjang');
    $this->get('/keranjang')->assertSee('Rp 135.000');
    $this->delete('/keranjang/'.$id)->assertRedirect('/keranjang');
    $this->get('/keranjang')->assertSee('data-keranjang-kosong', false);
});

it('merges the guest cart into the customer cart on sign-in', function () {
    $kaos = produk('Kaos', 50000, 10);
    $c = pelanggan(['email' => 'gabung@x.test']);

    $this->post('/keranjang', ['variant_id' => varianDari($kaos)->id, 'qty' => 2]);
    $this->post('/akun/masuk', ['email' => 'gabung@x.test', 'password' => 'Rahasia123']);

    $this->assertDatabaseHas('shop_cart_items', ['customer_id' => $c->id, 'variant_id' => varianDari($kaos)->id, 'qty' => 2]);
    $this->get('/keranjang')->assertSee('Rp 100.000');
});

it('places a guest transfer order with server-side totals, stock taken and copies of the product data', function () {
    Notification::fake();
    $manajer = shopUser('manajer-toko');
    $kaos = produk('Kaos', 50000, 5);
    $topi = produk('Topi', 25000, 3);

    $o = pesanLewatSitus($this, [[$kaos, 2], [$topi, 1]], ['subtotal' => 1, 'total' => 1]); // posted totals are ignored

    expect($o->nomor)->toMatch('#^INV/'.now()->format('Ymd').'/0001$#')
        ->and($o->status)->toBe(Order::MENUNGGU_BAYAR)
        ->and($o->subtotal)->toBe(125000)->and($o->ongkir)->toBe(15000)->and($o->total)->toBe(140000)
        ->and($o->customer_id)->toBeNull()->and($o->alamat['kota'])->toBe('Bandung')
        ->and($o->batas_bayar_at->diffInHours(now(), true))->toBeGreaterThan(23.9)
        ->and(varianDari($kaos)->stok)->toBe(3)->and(varianDari($topi)->stok)->toBe(2);
    expect(StockMovement::query()->where('jenis', StockMovement::PENJUALAN)->where('referensi_id', $o->id)->count())->toBe(2);

    // editing the product never changes the order
    $kaos->update(['nama' => ['id' => 'Kaos Baru']]);
    varianDari($kaos)->update(['harga' => 99000]);
    expect($o->items()->first()->only(['nama', 'harga']))->toBe(['nama' => 'Kaos', 'harga' => 50000]);

    $this->get('/keranjang')->assertSee('data-keranjang-kosong', false);
    $this->get($o->url())->assertOk()->assertSee($o->nomor)->assertSee('BCA 1234567890')->assertSee('data-form-bukti', false)->assertSee('Rp 140.000');

    Notification::assertSentTo(new AnonymousNotifiable, StatusPesanan::class, fn ($n, $ch, $notifiable) => $notifiable->routes['mail'] === 'rina@x.test');
    Notification::assertSentTo($manajer, PesananBaru::class);

    $o2 = pesanLewatSitus($this, [[$topi, 1]]);
    expect($o2->nomor)->toEndWith('/0002');
});

it('rejects a checkout when stock ran out meanwhile, without creating an order', function () {
    $kaos = produk('Kaos', 50000, 2);
    $this->post('/keranjang', ['variant_id' => varianDari($kaos)->id, 'qty' => 2]);
    app(Stok::class)->ubah(varianDari($kaos), -1, StockMovement::KELUAR);

    $this->post('/checkout', checkoutInput())->assertSessionHasErrors('checkout');
    expect(Order::query()->count())->toBe(0)->and(varianDari($kaos)->stok)->toBe(1);
});

it('requires sign-in at checkout when guest checkout is off', function () {
    settings()->set('toko.pesanan.checkout_tamu', false);
    $kaos = produk('Kaos', 50000, 2);
    $this->post('/keranjang', ['variant_id' => varianDari($kaos)->id]);

    $this->get('/checkout')->assertRedirect('/akun/masuk');
    $this->post('/checkout', checkoutInput())->assertRedirect('/akun/masuk');
    expect(Order::query()->count())->toBe(0);
});

it('lets a customer use a saved address and lists their orders', function () {
    $c = pelanggan();
    $a = $c->addresses()->create(alamatInput(['kota' => 'Surabaya']));
    $kaos = produk('Kaos', 50000, 5);
    $this->actingAs($c, 'customer');

    $o = pesanLewatSitus($this, [[$kaos, 1]], ['alamat' => [], 'alamat_id' => $a->id, 'email' => '']);
    expect($o->customer_id)->toBe($c->id)->and($o->email)->toBe($c->email)->and($o->alamat['kota'])->toBe('Surabaya');

    $this->get('/akun/pesanan')->assertOk()->assertSee($o->nomor);
});

it('does not need an address for store pickup or digital-only orders', function () {
    settings()->set('toko.pengiriman.ambil_di_toko', true);
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 1]], ['pengiriman' => 'ambil', 'alamat' => []]);
    expect($o->alamat)->toBeNull()->and($o->ongkir)->toBe(0);

    $ebook = produk('Ebook', 30000, 0, 'digital');
    $d = pesanLewatSitus($this, [[$ebook, 1]], ['pengiriman' => null, 'alamat' => []]);
    expect($d->alamat)->toBeNull()->and($d->pengiriman_kode)->toBeNull()->and($d->total)->toBe(30000);

    // paying a digital-only order completes it
    app(Pesanan::class)->ubahStatus($d, Order::DIBAYAR);
    expect($d->fresh()->status)->toBe(Order::SELESAI);
});

it('accepts a transfer receipt from the buyer and lets staff accept or reject it', function () {
    Notification::fake();
    $cs = shopUser('cs');
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 1]]);
    $bukti = fn () => ['nama_pengirim' => 'Rina', 'jumlah' => 65000, 'tanggal' => now()->toDateString(), 'berkas' => UploadedFile::fake()->image('bukti.jpg')];

    $this->post($o->url().'/bukti', $bukti())->assertRedirect($o->url());
    $p = PaymentProof::query()->sole();
    Storage::disk('local')->assertExists($p->path);
    Notification::assertSentTo($cs, BuktiTransferMasuk::class);
    $this->post($o->url().'/bukti', $bukti())->assertSessionHasErrorsIn('bukti', 'berkas'); // one pending at a time

    $this->actingAs($cs);
    Livewire::test(PesananDetail::class, ['orderId' => $o->id])->set('alasanTolak', 'Nominal tidak terbaca')->call('tolakBukti', $p->id);
    expect($p->fresh()->status)->toBe('ditolak')->and($o->fresh()->status)->toBe(Order::MENUNGGU_BAYAR);

    $this->post($o->url().'/bukti', $bukti())->assertRedirect($o->url());
    $p2 = PaymentProof::query()->where('status', 'menunggu')->sole();
    Livewire::test(PesananDetail::class, ['orderId' => $o->id])->call('terimaBukti', $p2->id);
    $o->refresh();
    expect($o->status)->toBe(Order::DIBAYAR)->and($o->dibayar)->toBe(65000)->and($p2->fresh()->diperiksa_oleh)->toBe($cs->id);
});

it('lets the buyer cancel only while unpaid, putting stock back', function () {
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 2]]);
    expect(varianDari($kaos)->stok)->toBe(3);

    $this->post($o->url().'/batal')->assertRedirect($o->url());
    expect($o->fresh()->status)->toBe(Order::DIBATALKAN)->and(varianDari($kaos)->stok)->toBe(5);
    expect(StockMovement::query()->where('jenis', StockMovement::BATAL)->count())->toBe(1);

    $o2 = pesanLewatSitus($this, [[$kaos, 1]]);
    app(Pesanan::class)->ubahStatus($o2, Order::DIBAYAR);
    $this->post($o2->url().'/batal')->assertForbidden();
});

it('expires unpaid orders after the deadline unless a receipt is waiting', function () {
    $kaos = produk('Kaos', 50000, 5);
    $lama = pesanLewatSitus($this, [[$kaos, 1]]);
    $berbukti = pesanLewatSitus($this, [[$kaos, 1]]);
    $berbukti->proofs()->create(['path' => 'x.jpg', 'nama_pengirim' => 'A', 'jumlah' => 1, 'tanggal' => now()->toDateString()]);
    $baru = pesanLewatSitus($this, [[$kaos, 1]]);
    Order::query()->whereKey([$lama->id, $berbukti->id])->update(['batas_bayar_at' => now()->subMinute()]);

    $this->artisan('shop:pesanan-kedaluwarsa')->assertSuccessful();

    expect($lama->fresh()->status)->toBe(Order::KEDALUWARSA)
        ->and($berbukti->fresh()->status)->toBe(Order::MENUNGGU_BAYAR)
        ->and($baru->fresh()->status)->toBe(Order::MENUNGGU_BAYAR)
        ->and(varianDari($kaos)->stok)->toBe(3);
});

it('moves orders through the allowed statuses only, with a tracking number for shipping', function () {
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 1]]);
    $this->actingAs(shopUser('staf-gudang'));
    $detail = fn () => Livewire::test(PesananDetail::class, ['orderId' => $o->id]);

    expect(fn () => app(Pesanan::class)->ubahStatus($o, Order::DIKIRIM))->toThrow(PesananException::class);

    $detail()->set('statusBaru', Order::DIBAYAR)->call('ubahStatus')->assertHasNoErrors();
    $detail()->set('statusBaru', Order::SELESAI)->call('ubahStatus')->assertHasErrors('statusBaru'); // must ship first
    $detail()->set('statusBaru', Order::DIBATALKAN)->call('ubahStatus')->assertHasErrors('statusBaru'); // no cancel permission
    $detail()->set('statusBaru', Order::DIPROSES)->call('ubahStatus');
    $detail()->set('statusBaru', Order::DIKIRIM)->call('ubahStatus')->assertHasErrors('resi');
    $detail()->set('statusBaru', Order::DIKIRIM)->set('resi', 'JNE123')->call('ubahStatus')->assertHasNoErrors();
    $detail()->set('statusBaru', Order::SELESAI)->set('catatanStatus', 'Terima kasih')->call('ubahStatus');

    $o->refresh();
    expect($o->status)->toBe(Order::SELESAI)->and($o->resi)->toBe('JNE123')->and($o->selesai_at)->not->toBeNull()
        ->and($o->histories()->pluck('ke')->all())->toBe([Order::MENUNGGU_BAYAR, Order::DIBAYAR, Order::DIPROSES, Order::DIKIRIM, Order::SELESAI]);
});

it('starts cash-on-delivery orders in processing and marks them paid on completion', function () {
    settings()->set('toko.pembayaran.cod', true);
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 1]], ['metode_bayar' => 'cod']);
    expect($o->status)->toBe(Order::DIPROSES)->and($o->batas_bayar_at)->toBeNull();

    $p = app(Pesanan::class);
    $p->ubahStatus($o, Order::DIKIRIM);
    $p->ubahStatus($o, Order::SELESAI);
    expect($o->fresh()->dibayar)->toBe(65000);
});

it('links guest orders to the account once its email is verified', function () {
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 1]], ['email' => 'Tamu@X.test']);
    $c = pelanggan(['email' => 'tamu@x.test', 'email_verified_at' => null]);
    expect($o->fresh()->customer_id)->toBeNull();

    $c->markEmailAsVerified();
    expect($o->fresh()->customer_id)->toBe($c->id);
});

it('finds an order by number and email, and serves the invoice PDF', function () {
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 1]]);

    $this->get('/cek-pesanan')->assertOk();
    $this->post('/cek-pesanan', ['nomor' => $o->nomor, 'email' => 'lain@x.test'])->assertSessionHasErrors('nomor');
    $this->post('/cek-pesanan', ['nomor' => $o->nomor, 'email' => 'RINA@x.test'])->assertRedirect($o->url());
    $this->get('/pesanan/'.str_repeat('a', 48))->assertNotFound();

    $this->get($o->url().'/invoice')->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs(shopUser('kasir'))->get(route('dk.shop.admin.pesanan.invoice', $o->id))->assertOk();
});

it('shows orders to staff with the right permissions', function () {
    $kaos = produk('Kaos', 50000, 5);
    $o = pesanLewatSitus($this, [[$kaos, 1]]);

    $this->actingAs(shopUser('cs'))->get(route('dk.shop.admin.pesanan'))->assertOk();
    $this->get(route('dk.shop.admin.pesanan.show', $o->id))->assertOk()->assertSee($o->nomor)->assertSee('data-shop-ubah-status', false);
    $this->actingAs(shopUser('kasir'))->get(route('dk.shop.admin.pesanan.show', $o->id))->assertOk()->assertDontSee('data-shop-ubah-status', false);
});
