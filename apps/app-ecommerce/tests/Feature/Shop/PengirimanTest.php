<?php

use App\Shop\Pesanan\Livewire\PesananDetail;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pesanan;
use Digitalku\Modules\Shipping\Models\ShippingRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    settings()->set('toko.pembayaran.rekening', 'BCA 1234567890 a.n. Toko Contoh');
    ShippingRate::query()->delete();
    ShippingRate::query()->create(['nama' => 'Reguler', 'kode' => 'reguler', 'biaya_per_kg' => 20000, 'estimasi' => '3-5 hari']);
    ShippingRate::query()->create(['nama' => 'Reguler', 'kode' => 'reguler', 'provinsi' => '32', 'kota' => '32.73', 'biaya_tetap' => 8000]);
});

function alamatBandung(array $o = []): array
{
    return $o + ['penerima' => 'Rina', 'telepon' => '081234567890', 'alamat' => 'Jl. Braga 1', 'provinsi' => 'Jawa Barat', 'kota' => 'Kota Bandung', 'kode_pos' => '40111'];
}

it('asks for the address first, then prices shipping by zone through module-shipping', function () {
    $kaos = produk('Kaos', 50000, 5);
    $this->post('/keranjang', ['variant_id' => $kaos->variants()->first()->id, 'qty' => 2]);

    $this->get('/checkout')->assertOk()->assertSee('data-perlu-hitung', false)->assertDontSee('manual:toko:reguler');

    $this->post('/checkout', ['hitung' => '1', 'alamat' => alamatBandung()])->assertRedirect('/checkout');
    $this->get('/checkout')->assertOk()->assertDontSee('data-perlu-hitung', false)->assertSee('value="manual:toko:reguler"', false)->assertSee('Rp 8.000');

    $this->post('/checkout', ['nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '081234567890', 'pengiriman' => 'manual:toko:reguler',
        'metode_bayar' => 'transfer', 'alamat' => alamatBandung(['kota' => 'Kabupaten Garut'])])->assertRedirect();

    // priced again on the server with the address actually submitted (outside the city zone: 1 kg × 20.000)
    $o = Order::query()->sole();
    expect($o->ongkir)->toBe(20000)->and($o->pengiriman_kode)->toBe('manual:toko:reguler')->and($o->total)->toBe(120000)
        ->and($o->pengiriman_label)->toBe('Reguler (3-5 hari)');
});

it('uses the customer main address for rates right away', function () {
    $c = pelanggan();
    $c->addresses()->create(alamatBandung())->jadikanUtama();
    $kaos = produk('Kaos', 50000, 5);
    $this->actingAs($c, 'customer');
    $this->post('/keranjang', ['variant_id' => $kaos->variants()->first()->id]);

    $this->get('/checkout')->assertOk()->assertSee('Rp 8.000')->assertDontSee('data-perlu-hitung', false);
});

it('books a courier waybill from the order page and shows tracking to the buyer', function () {
    settings()->set('shipping.biteship.enabled', true);
    settings()->set('shipping.biteship.api_key', 'biteship_test.k');
    settings()->set('shipping.origin.kode_pos', '40115');
    Http::fake([
        'api.biteship.com/v1/rates/couriers' => Http::response(['pricing' => [['courier_code' => 'jne', 'courier_name' => 'JNE', 'courier_service_code' => 'reg', 'courier_service_name' => 'REG', 'price' => 11000]]]),
        'api.biteship.com/v1/orders' => Http::response(['id' => 'b1', 'courier' => ['waybill_id' => 'JNE777']]),
        'api.biteship.com/v1/trackings/*' => Http::response(['status' => 'picked', 'history' => [['note' => 'Paket diambil kurir', 'updated_at' => '2026-12-05 10:00']]]),
    ]);
    $kaos = produk('Kaos', 50000, 5);
    $this->post('/keranjang', ['variant_id' => $kaos->variants()->first()->id]);
    $this->post('/checkout', ['nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '081234567890', 'pengiriman' => 'biteship:jne:reg',
        'metode_bayar' => 'transfer', 'alamat' => alamatBandung()])->assertRedirect();
    $o = Order::query()->sole();
    expect($o->ongkir)->toBe(11000)->and($o->kurir)->toBe('jne')->and($o->layanan)->toBe('reg');
    app(Pesanan::class)->ubahStatus($o, Order::DIBAYAR);

    $this->actingAs(shopUser('staf-gudang'));
    Livewire::test(PesananDetail::class, ['orderId' => $o->id])->assertSee('data-buat-resi', false)->call('buatResi');
    expect($o->fresh()->resi)->toBe('JNE777');

    $this->get($o->url())->assertOk()->assertSee('data-lacak', false)->assertSee('Paket diambil kurir');
});
