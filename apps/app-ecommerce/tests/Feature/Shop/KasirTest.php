<?php

use App\Shop\Kasir\Kasir;
use App\Shop\Kasir\Livewire\Kasir as Layar;
use App\Shop\Kasir\Models\CashMove;
use App\Shop\Kasir\Models\Shift;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Stok\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function baris($p, int $qty, int $diskon = 0): array
{
    return ['variant_id' => $p->variants()->firstOrFail()->id, 'qty' => $qty, 'diskon' => $diskon];
}

it('sells from an open shift with mixed payments, change and stock out, then closes with a cash count', function () {
    $kasir = shopUser('kasir');
    $k = app(Kasir::class);
    $kaos = produk('Kaos', 50000, 10);
    $topi = produk('Topi', 30000, 5);

    expect(fn () => $k->jual(new Shift(['ditutup_at' => now()]), $kasir, [baris($kaos, 1)], 0, []))->toThrow(PesananException::class);
    $shift = $k->bukaShift($kasir, 200000);
    expect(fn () => $k->bukaShift($kasir, 0))->toThrow(PesananException::class, __('shop::shop.kasir.err.shift_terbuka'));

    // 2×50.000 + 30.000 = 130.000, line discount 5.000 → 125.000; paid 25.000 QRIS + 150.000 cash → change 50.000
    $o = $k->jual($shift, $kasir, [baris($kaos, 2, 5000), baris($topi, 1)], 0, [
        ['metode' => 'qris', 'jumlah' => 25000, 'referensi' => 'QR-1'], ['metode' => 'tunai', 'jumlah' => 150000],
    ]);
    expect($o->only(['kanal', 'status', 'subtotal', 'diskon', 'total', 'dibayar', 'kembalian', 'metode_bayar', 'shift_id', 'user_id']))->toBe([
        'kanal' => 'kasir', 'status' => 'selesai', 'subtotal' => 130000, 'diskon' => 5000, 'total' => 125000, 'dibayar' => 125000,
        'kembalian' => 50000, 'metode_bayar' => 'campuran', 'shift_id' => $shift->id, 'user_id' => $kasir->id,
    ])->and($o->nomor)->toStartWith('POS/')->and($o->payments()->count())->toBe(2);
    expect($kaos->variants()->first()->stok)->toBe(8)->and($topi->variants()->first()->stok)->toBe(4);

    // short payment and non-cash over the total are refused
    expect(fn () => $k->jual($shift, $kasir, [baris($kaos, 1)], 0, [['metode' => 'tunai', 'jumlah' => 10000]]))->toThrow(PesananException::class);
    expect(fn () => $k->jual($shift, $kasir, [baris($kaos, 1)], 0, [['metode' => 'kartu', 'jumlah' => 60000]]))->toThrow(PesananException::class, __('shop::shop.kasir.err.non_tunai_lebih'));
    // not more than in stock
    expect(fn () => $k->jual($shift, $kasir, [baris($topi, 9)], 0, [['metode' => 'tunai', 'jumlah' => 300000]]))->toThrow(PesananException::class);

    $k->gerakKas($shift, CashMove::SETOR, 100000, 'Ke brankas', $kasir);
    // 200.000 + 150.000 cash − 50.000 change − 100.000 drop
    expect($k->kasSeharusnya($shift))->toBe(200000);
    expect(fn () => $k->gerakKas($shift, CashMove::KELUAR, 999999, null, $kasir))->toThrow(PesananException::class);

    $tutup = $k->tutupShift($shift, 195000, 'Kurang 5rb');
    expect($tutup->only(['kas_seharusnya', 'kas_dihitung', 'selisih']))->toBe(['kas_seharusnya' => 200000, 'kas_dihitung' => 195000, 'selisih' => -5000])
        ->and($tutup->ditutup_at)->not->toBeNull()->and($k->shiftAktif($kasir))->toBeNull();
});

it('keeps cashier discounts within the limit unless the role may discount freely', function () {
    settings()->set('toko.kasir.batas_diskon', 10);
    $kaos = produk('Kaos', 100000, 10);
    $k = app(Kasir::class);
    $kasir = shopUser('kasir');
    $shift = $k->bukaShift($kasir, 0);

    expect(fn () => $k->jual($shift, $kasir, [baris($kaos, 1, 5000)], 6000, [['metode' => 'tunai', 'jumlah' => 100000]]))
        ->toThrow(PesananException::class, __('shop::shop.kasir.err.diskon', ['batas' => '10']));
    expect($k->jual($shift, $kasir, [baris($kaos, 1, 5000)], 5000, [['metode' => 'tunai', 'jumlah' => 90000]])->total)->toBe(90000);

    $manajer = shopUser('manajer-toko');
    $s2 = $k->bukaShift($manajer, 0);
    expect($k->jual($s2, $manajer, [baris($kaos, 1)], 50000, [['metode' => 'tunai', 'jumlah' => 50000]])->total)->toBe(50000);
});

it('returns items: stock back, cash out of the drawer, fully returned sale becomes dikembalikan', function () {
    $k = app(Kasir::class);
    $kasir = shopUser('kasir');
    $kaos = produk('Kaos', 50000, 10);
    $shift = $k->bukaShift($kasir, 100000);
    // order discount 10.000 on 100.000 → the refund keeps the proportion
    $o = $k->jual($shift, $kasir, [baris($kaos, 2)], 10000, [['metode' => 'tunai', 'jumlah' => 90000]]);
    $item = $o->items()->first();

    $r = $k->retur($o, [$item->id => 1], 'Ukuran tidak cocok', 'tunai', $shift, $kasir);
    expect($r->total)->toBe(45000)->and($r->nomor)->toStartWith('RTR/')->and($o->refresh()->status)->toBe(Order::SELESAI)
        ->and($o->dibayar)->toBe(45000)->and($item->refresh()->qty_retur)->toBe(1)
        ->and($kaos->variants()->first()->stok)->toBe(9)
        ->and($k->kasSeharusnya($shift))->toBe(100000 + 90000 - 45000);
    expect((int) StockMovement::query()->where('jenis', StockMovement::RETUR)->sum('jumlah'))->toBe(1);

    expect(fn () => $k->retur($o, [$item->id => 2], 'x', 'tunai', $shift, $kasir))->toThrow(PesananException::class, __('shop::shop.kasir.err.qty_retur'));
    $k->retur($o, [$item->id => 1], 'Rusak', 'transfer', $shift, $kasir);
    expect($o->refresh()->status)->toBe(Order::DIKEMBALIKAN)->and($kaos->variants()->first()->stok)->toBe(10)
        ->and($k->kasSeharusnya($shift))->toBe(145000); // transfer refund leaves the drawer alone

    // a manual "dikembalikan" later never puts the returned items back twice
    $o2 = $k->jual($shift, $kasir, [baris($kaos, 2)], 0, [['metode' => 'tunai', 'jumlah' => 100000]]);
    $k->retur($o2, [$o2->items()->first()->id => 1], 'x', 'tunai', $shift, $kasir);
    app(Pesanan::class)->ubahStatus($o2->refresh(), Order::DIKEMBALIKAN);
    expect($kaos->variants()->first()->stok)->toBe(10);
});

it('runs the cashier screen: open shift, scan, pay with exact cash, print the receipt', function () {
    $kasir = shopUser('kasir');
    $kaos = produk('Kaos', 50000, 10);
    $v = $kaos->variants()->first();
    $v->update(['barcode' => '8991234567890']);
    $this->actingAs($kasir);

    $this->get('/admin/shop/kasir')->assertOk()->assertSee('data-buka-shift', false);
    $lw = Livewire::test(Layar::class)->set('kasAwal', 50000)->call('bukaShift')->assertSee('data-kasir-cari', false)
        ->set('cari', '8991234567890')->call('scan')->assertSee('data-baris="'.$v->id.'"', false)
        ->call('tambah', $v->id)->assertSee('Rp 100.000')
        ->call('uangPas')->call('proses')->assertSet('keranjang', [])->assertDispatched('dk-kasir-struk');
    $o = Order::query()->sole();
    expect($o->total)->toBe(100000)->and($o->kembalian)->toBe(0);

    $this->get('/admin/shop/kasir/struk/'.$o->id.'?cetak=1')->assertOk()->assertSee($o->nomor)->assertSee('data-struk', false)->assertSee('window.print()', false);

    $lw->call('bukaPanel', 'tutup')->assertSee('data-kas-seharusnya', false)->assertSee('Rp 150.000')
        ->set('kasDihitung', 150000)->call('tutupShift')->assertSee('data-buka-shift', false);

    $this->actingAs(shopUser('cs'));
    $this->get('/admin/shop/kasir')->assertForbidden();
});
