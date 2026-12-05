<?php

use App\Shop\Katalog\Models\Category;
use App\Shop\Keranjang\Baris;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pengiriman\OngkirSederhana;
use App\Shop\Pesanan\Pengiriman\PenyediaOngkir;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Pesanan\Rincian;
use App\Shop\Promo\Kupon;
use App\Shop\Promo\Livewire\KuponForm;
use App\Shop\Promo\Livewire\KuponTable;
use App\Shop\Promo\Models\Coupon;
use App\Shop\Promo\Models\CouponUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->bind(PenyediaOngkir::class, OngkirSederhana::class);
    $this->app->forgetInstance(Pesanan::class);
    settings()->set('toko.pembayaran.rekening', 'BCA 123 a.n. Toko');
});

function kupon(array $attr = []): Coupon
{
    return Coupon::query()->create($attr + ['kode' => 'HEMAT10', 'jenis' => Coupon::PERSEN, 'nilai' => 10]);
}

/** Puts products in the cart and checks out with the coupon applied first; returns the response of placing the order. */
function belanjaDenganKupon($test, array $produk, ?string $kode, array $override = [])
{
    foreach ($produk as [$p, $qty]) {
        $test->post('/keranjang', ['variant_id' => $p->variants()->firstOrFail()->id, 'qty' => $qty]);
    }
    $input = $override + ['nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '081234567890', 'pengiriman' => 'flat', 'metode_bayar' => 'transfer', 'alamat' => alamatInput()];
    if ($kode !== null) {
        $r = $test->post('/checkout', $input + ['kupon' => $kode, 'pakai_kupon' => '1'])->assertRedirect('/checkout');
        if (session('status') === null) {
            return $r; // the coupon was refused
        }
    }

    return $test->post('/checkout', $input);
}

it('applies a percent coupon at checkout, recomputes it on the server and counts the use', function () {
    $kaos = produk('Kaos', 50000, 10);
    kupon(['maks_potongan' => 8000, 'deskripsi' => 'Diskon pembukaan']);

    foreach ([[$kaos, 2]] as [$p, $qty]) {
        $this->post('/keranjang', ['variant_id' => $p->variants()->firstOrFail()->id, 'qty' => $qty]);
    }
    $this->post('/checkout', ['kupon' => 'hemat10', 'pakai_kupon' => '1'])->assertRedirect('/checkout')->assertSessionHasNoErrors();
    $this->get('/checkout')->assertOk()->assertSee('data-kupon-aktif="HEMAT10"', false)->assertSee('−Rp 8.000')->assertSee('Diskon pembukaan');

    $this->post('/checkout', ['nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '081234567890', 'pengiriman' => 'flat', 'metode_bayar' => 'transfer', 'alamat' => alamatInput()])
        ->assertSessionHasNoErrors();

    $o = Order::query()->sole();
    // 10% of 100.000 = 10.000, capped at 8.000
    expect($o->subtotal)->toBe(100000)->and($o->diskon)->toBe(8000)->and($o->total)->toBe(107000)->and($o->kupon_kode)->toBe('HEMAT10');
    expect(CouponUsage::query()->sole()->only(['order_id', 'email', 'potongan']))->toBe(['order_id' => $o->id, 'email' => 'rina@x.test', 'potongan' => 8000]);
    $this->get($o->url())->assertSee('HEMAT10')->assertSee('Rp 107.000');

    // cancelling gives the use back
    app(Pesanan::class)->ubahStatus($o, Order::DIBATALKAN);
    expect(CouponUsage::query()->count())->toBe(0);
});

it('refuses coupons that are unknown, inactive, outside their period, used up or below the minimum', function () {
    $kaos = produk('Kaos', 50000, 10);
    $cek = fn (string $kode) => $this->post('/checkout', ['kupon' => $kode, 'pakai_kupon' => '1'])->assertSessionHasErrors('kupon');
    $this->post('/keranjang', ['variant_id' => $kaos->variants()->firstOrFail()->id, 'qty' => 1]);

    $cek('TIDAKADA');
    kupon(['kode' => 'MATI', 'aktif' => false]);
    $cek('MATI');
    kupon(['kode' => 'NANTI', 'mulai_at' => now()->addDay()]);
    $cek('NANTI');
    kupon(['kode' => 'LEWAT', 'selesai_at' => now()->subMinute()]);
    $cek('LEWAT');
    kupon(['kode' => 'MINIMAL', 'min_belanja' => 60000]);
    $this->post('/checkout', ['kupon' => 'MINIMAL', 'pakai_kupon' => '1'])->assertSessionHasErrors(['kupon' => __('shop::shop.kupon.err.min_belanja', ['nilai' => 'Rp 60.000'])]);

    // per-customer limit counts guests by email; the total limit counts everyone
    $sekali = kupon(['kode' => 'SEKALI', 'jenis' => Coupon::NOMINAL, 'nilai' => 5000, 'batas_per_pelanggan' => 1, 'batas_total' => 2]);
    belanjaDenganKupon($this, [], 'SEKALI')->assertSessionHasNoErrors();
    expect(Order::query()->sole()->diskon)->toBe(5000);
    belanjaDenganKupon($this, [[$kaos, 1]], 'SEKALI')->assertSessionHasErrors('kupon');
    belanjaDenganKupon($this, [[$kaos, 1]], 'SEKALI', ['email' => 'lain@x.test'])->assertSessionHasNoErrors();
    expect($sekali->usages()->count())->toBe(2);
    belanjaDenganKupon($this, [[$kaos, 1]], 'SEKALI', ['email' => 'ketiga@x.test'])->assertSessionHasErrors(['kupon' => __('shop::shop.kupon.err.habis')]);
});

it('limits a coupon to products and categories (with sub-categories) and supports free shipping', function () {
    $induk = Category::query()->create(['nama' => ['id' => 'Pakaian'], 'slug' => 'pakaian']);
    $anak = Category::query()->create(['nama' => ['id' => 'Kaos'], 'slug' => 'kaos', 'parent_id' => $induk->id]);
    $kaos = produk('Kaos', 50000, 10);
    $kaos->categories()->sync([$anak->id]);
    $topi = produk('Topi', 30000, 10);
    $mug = produk('Mug', 20000, 10);

    $c = kupon(['kode' => 'PAKAIAN', 'nilai' => 50, 'kategori' => [$induk->id], 'kecuali_produk' => [$mug->id]]);
    $baris = collect([new Baris($kaos->variants()->first(), 1), new Baris($topi->variants()->first(), 1)]);
    $kupon = app(Kupon::class);
    expect($kupon->potongan($c, $baris, 15000))->toBe([25000, 0]); // only the shirt (sub-category of Pakaian)

    $c->update(['kategori' => null, 'produk' => [$mug->id]]);
    expect(fn () => $kupon->periksa('PAKAIAN', $baris, null, null))->toThrow(PesananException::class, __('shop::shop.kupon.err.tidak_berlaku'));

    $ongkir = kupon(['kode' => 'ONGKIR', 'jenis' => Coupon::ONGKIR, 'nilai' => 0, 'maks_potongan' => 10000]);
    expect($kupon->potongan($ongkir, $baris, 15000))->toBe([0, 10000]);
    belanjaDenganKupon($this, [[$kaos, 1]], 'ONGKIR')->assertSessionHasNoErrors();
    expect(Order::query()->sole()->only(['ongkir', 'diskon', 'total']))->toBe(['ongkir' => 15000, 'diskon' => 10000, 'total' => 55000]);
});

it('adds or shows the global tax and keeps the rate on the order', function () {
    settings()->set('toko.pajak.aktif', true);
    settings()->set('toko.pajak.tarif', 11);
    settings()->set('toko.pajak.termasuk', false);

    $r = Rincian::hitung(100000, 15000, 10000);
    expect([$r->pajak, $r->total])->toBe([9900, 114900]); // 11% of (100.000 - 10.000), shipping untaxed

    settings()->set('toko.pajak.ongkir', true);
    expect(Rincian::hitung(100000, 15000, 0, 5000)->pajak)->toBe(12100); // + shipping after its discount

    settings()->set('toko.pajak.ongkir', false);
    settings()->set('toko.pajak.termasuk', true);
    $r = Rincian::hitung(111000, 15000);
    expect([$r->pajak, $r->total])->toBe([11000, 126000]); // included: shown, total unchanged

    $kaos = produk('Kaos', 111000, 5);
    belanjaDenganKupon($this, [[$kaos, 1]], null)->assertSessionHasNoErrors();
    $o = Order::query()->sole();
    expect($o->only(['pajak', 'pajak_tarif', 'pajak_termasuk', 'total']))->toBe(['pajak' => 11000, 'pajak_tarif' => 11.0, 'pajak_termasuk' => true, 'total' => 126000])
        ->and($o->pajakLabel())->toBe('PPN 11% (termasuk)');
    $this->get($o->url())->assertSee('PPN 11% (termasuk)')->assertSee('Rp 11.000');

    // a later rate change never touches the order
    settings()->set('toko.pajak.tarif', 12);
    expect($o->refresh()->pajakLabel())->toBe('PPN 11% (termasuk)');
});

it('lets the store manager manage coupons and blocks deleting used ones', function () {
    $this->actingAs(shopUser('manajer-toko'));
    $this->get('/admin/shop/kupon')->assertOk()->assertSee(helpMark('kupon.help.table'), false);

    Livewire::test(KuponForm::class)->call('open')
        ->set('data.kode', 'baru-25')->set('data.jenis', Coupon::PERSEN)->set('data.nilai', 150)
        ->call('submit')->assertHasErrors('data.nilai')
        ->set('data.nilai', 25)->set('data.batas_total', '')->set('data.produk', [])->call('submit')->assertHasNoErrors();
    $c = Coupon::query()->sole();
    expect($c->kode)->toBe('BARU-25')->and($c->produk)->toBeNull()->and($c->batas_total)->toBeNull()->and($c->aktif)->toBeTrue();

    Livewire::test(KuponTable::class)->assertSee('BARU-25')->assertSee('25%');

    $kaos = produk('Kaos', 50000, 5);
    auth('web')->logout();
    belanjaDenganKupon($this, [[$kaos, 1]], 'BARU-25')->assertSessionHasNoErrors();
    $this->actingAs(shopUser('manajer-toko'));
    expect($c->deletionBlocker())->not->toBeNull();

    $this->actingAs(shopUser('kasir'));
    $this->get('/admin/shop/kupon')->assertForbidden();
});
