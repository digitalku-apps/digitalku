<?php

use App\Shop\Kasir\Kasir;
use App\Shop\Katalog\Models\Category;
use App\Shop\Keranjang\Baris;
use App\Shop\Laporan\Laporan;
use App\Shop\Laporan\Livewire\LaporanToko;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pengiriman\OngkirSederhana;
use App\Shop\Pesanan\Pengiriman\PenyediaOngkir;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Notifications\StokMenipis;
use App\Shop\Stok\Stok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->bind(PenyediaOngkir::class, OngkirSederhana::class);
    $this->app->forgetInstance(Pesanan::class);
    settings()->set('toko.pembayaran.rekening', 'BCA 123');
});

/** An online order placed through Pesanan::buat, optionally moved to $status. */
function pesananOnline($produk, int $qty, ?string $status = null): Order
{
    $baris = collect([new Baris($produk->variants()->first(), $qty)]);
    $o = app(Pesanan::class)->buat($baris, ['nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '0812345678', 'alamat' => alamatInput(), 'pengiriman' => 'flat', 'metode_bayar' => 'transfer'], null);
    if ($status !== null) {
        app(Pesanan::class)->ubahStatus($o, $status);
    }

    return $o;
}

it('counts paid sales by day, channel, product and category, minus cashier returns', function () {
    $pakaian = Category::query()->create(['nama' => ['id' => 'Pakaian'], 'slug' => 'pakaian']);
    $kaos = produk('Kaos', 50000, 50);
    $kaos->categories()->sync([$pakaian->id]);
    $topi = produk('Topi', 30000, 50);

    pesananOnline($kaos, 2, Order::DIBAYAR);          // 100.000 + 15.000 shipping
    pesananOnline($topi, 1);                          // unpaid: not counted
    pesananOnline($topi, 1, Order::DIBATALKAN);       // cancelled: not counted

    $kasir = shopUser('kasir');
    $k = app(Kasir::class);
    $shift = $k->bukaShift($kasir, 100000);
    $pos = $k->jual($shift, $kasir, [['variant_id' => $topi->variants()->first()->id, 'qty' => 2]], 0, [['metode' => 'tunai', 'jumlah' => 60000]]);
    $k->retur($pos, [$pos->items()->first()->id => 1], 'Rusak', 'tunai', $shift, $kasir);

    $hari = now(Laporan::zona())->toDateString();
    $l = app(Laporan::class);
    $r = $l->ringkasan($hari, $hari);
    expect($r)->toMatchArray(['transaksi' => 2, 'omzet' => 175000, 'ongkir' => 15000, 'retur' => 30000, 'bersih' => 145000]);
    expect($l->ringkasan($hari, $hari, 'kasir'))->toMatchArray(['transaksi' => 1, 'omzet' => 60000, 'retur' => 30000]);
    expect($l->perKanal($hari, $hari))->toBe([['kanal' => 'online', 'transaksi' => 1, 'omzet' => 115000], ['kanal' => 'kasir', 'transaksi' => 1, 'omzet' => 60000]]);
    expect($l->harian(now(Laporan::zona())->subDays(2)->toDateString(), $hari))->toHaveCount(3)
        ->and(collect($l->harian($hari, $hari))->sole()['omzet'])->toBe(175000);

    $produk = $l->perProduk($hari, $hari);
    expect($produk[0])->toMatchArray(['nama' => 'Kaos', 'qty' => 2, 'omzet' => 100000])
        ->and($produk[1])->toMatchArray(['nama' => 'Topi', 'qty' => 1, 'omzet' => 30000]); // 2 sold, 1 returned
    expect($l->perKategori($hari, $hari))->toBe([['kategori' => 'Pakaian', 'qty' => 2, 'omzet' => 100000]]);

    $k->tutupShift($shift, 130000, null);
    expect($l->perShift($hari, $hari)[0])->toMatchArray(['transaksi' => 1, 'penjualan' => 60000, 'kas_seharusnya' => 130000, 'selisih' => 0]);
});

it('shows the reports page with tabs and exports the open tab', function () {
    $kaos = produk('Kaos', 50000, 3);
    pesananOnline($kaos, 1, Order::DIBAYAR);
    $this->actingAs(shopUser('manajer-toko'));

    $this->get('/admin/shop/laporan')->assertOk()->assertSee(helpMark('laporan.help.filter'), false);
    Livewire::test(LaporanToko::class)->assertSee('Rp 65.000')
        ->call('pilihTab', 'produk')->assertSee('Kaos')
        ->call('pilihTab', 'stok')->assertSee('data-laporan-tabel', false)
        ->call('periode', 'bulan_lalu')->call('pilihTab', 'produk')->assertSee(__('shop::shop.laporan.kosong'))
        ->call('periode', '30')->call('ekspor')->assertFileDownloaded();

    Livewire::test(LaporanToko::class)->set('dari', 'bukan-tanggal')->assertSet('dari', now(Laporan::zona())->subDays(29)->toDateString());

    $this->actingAs(shopUser('kasir'));
    $this->get('/admin/shop/laporan')->assertForbidden();
});

it('puts store widgets on the dashboard and tells stock staff when stock runs low', function () {
    Notification::fake();
    settings()->set('toko.stok.menipis', 5);
    $gudang = shopUser('staf-gudang');
    $kaos = produk('Kaos', 50000, 7);
    $v = $kaos->variants()->first();

    app(Stok::class)->ubah($v, -1, StockMovement::KELUAR); // 6: still fine
    Notification::assertNothingSent();
    app(Stok::class)->ubah($v, -2, StockMovement::KELUAR); // 4: crossed
    app(Stok::class)->ubah($v, -1, StockMovement::KELUAR); // 3: already low, no repeat
    Notification::assertSentToTimes($gudang, StokMenipis::class, 1);

    pesananOnline($kaos, 1, Order::DIBAYAR);
    $this->actingAs(shopUser('manajer-toko'));
    $this->get('/admin')->assertOk()->assertSee('data-shop-widget="pesanan"', false)->assertSee('data-shop-widget="grafik"', false)
        ->assertSee('data-shop-widget="stok"', false)->assertSee('Rp 65.000');

    $this->actingAs(shopUser('kasir'));
    $this->get('/admin')->assertOk()->assertSee('data-shop-widget="pesanan"', false)->assertDontSee('data-shop-widget="grafik"', false);
});
