<?php

use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Notifications\PembayaranOnline;
use App\Shop\Pesanan\Pembayaran\BayarOnline;
use App\Shop\Pesanan\Pengiriman\OngkirSederhana;
use App\Shop\Pesanan\Pengiriman\PenyediaOngkir;
use App\Shop\Pesanan\Pesanan;
use Digitalku\Modules\Payment\Models\Transaction;
use Digitalku\Modules\Payment\Payment;
use Digitalku\Modules\Payment\PaymentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

const SNAP = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

beforeEach(function () {
    $this->app->bind(PenyediaOngkir::class, OngkirSederhana::class);
    $this->app->forgetInstance(Pesanan::class);
    settings()->set('payment.midtrans.enabled', true);
    settings()->set('payment.midtrans.mode', 'sandbox');
    settings()->set('payment.midtrans.server_key', 'SB-Mid-server-test');
    Http::fake([SNAP => Http::response(['token' => 'tok', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/tok'], 201)]);
});

/** Guest checkout paying online; returns the order. */
function pesanOnline($test, int $qty = 2): Order
{
    $kaos = produk('Kaos Online', 50000, 5);
    $test->post('/keranjang', ['variant_id' => $kaos->variants()->firstOrFail()->id, 'qty' => $qty]);
    $test->post('/checkout', [
        'nama' => 'Rina', 'email' => 'rina@x.test', 'telepon' => '081234567890', 'pengiriman' => 'flat', 'metode_bayar' => 'online',
        'alamat' => alamatInput(),
    ])->assertSessionHasNoErrors()->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/tok');

    return Order::query()->latest('id')->firstOrFail();
}

it('offers online payment only while module-payment is set up and sends the order to Midtrans', function () {
    expect(Pesanan::metodeBayar())->toContain(Order::ONLINE);
    settings()->set('toko.pembayaran.online', false);
    expect(Pesanan::metodeBayar())->not->toContain(Order::ONLINE);
    settings()->set('toko.pembayaran.online', true);
    settings()->set('payment.midtrans.enabled', false);
    expect(Pesanan::metodeBayar())->not->toContain(Order::ONLINE);
    settings()->set('payment.midtrans.enabled', true);

    $o = pesanOnline($this);

    expect($o->status)->toBe(Order::MENUNGGU_BAYAR)->and($o->metode_bayar)->toBe(Order::ONLINE)->and($o->total)->toBe(115000);
    $trx = Transaction::query()->sole();
    expect($trx->type)->toBe(BayarOnline::TYPE)->and($trx->payable_id)->toBe((string) $o->id)->and($trx->amount)->toBe(115000)
        ->and($trx->user_id)->toBeNull()->and($trx->return_url)->toBe($o->url())
        ->and($trx->expires_at->lte($o->batas_bayar_at))->toBeTrue();
    Http::assertSent(function (Request $r) {
        $sum = array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $r['item_details']));

        return $r->url() === SNAP && $sum === 115000 && count($r['item_details']) === 2 && $r['item_details'][1]['id'] === 'ongkir'
            && $r['customer_details']['email'] === 'rina@x.test';
    });

    // the order page offers "pay now" and shows the online status; paying again reuses the open transaction
    $this->get($o->url())->assertOk()->assertSee('data-bayar-online', false)->assertSee('data-online="pending"', false)
        ->assertDontSee('data-form-bukti', false);
    $this->post($o->url().'/bayar')->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/tok');
    expect(Transaction::query()->count())->toBe(1);
});

it('lets only the owner or a holder of the secret link start paying', function () {
    $o = pesanOnline($this);
    $this->flushSession();
    $this->app->forgetInstance('session.store');

    // a bare order id is not enough
    session()->forget(BayarOnline::AKSES);
    expect(fn () => app(Payment::class)->start(BayarOnline::TYPE, (string) $o->id, null))->toThrow(PaymentException::class);

    // the owner may pay without the link
    $c = pelanggan(['email' => 'rina@x.test']);
    $o->update(['customer_id' => $c->id]);
    $this->actingAs($c, 'customer');
    expect(app(Payment::class)->start(BayarOnline::TYPE, (string) $o->id, null)->amount)->toBe(115000);

    // transfer orders and orders past their deadline cannot be paid online
    $o->update(['metode_bayar' => Order::TRANSFER]);
    expect(fn () => app(Payment::class)->start(BayarOnline::TYPE, (string) $o->id, null))->toThrow(PaymentException::class);
    $o->update(['metode_bayar' => Order::ONLINE, 'batas_bayar_at' => now()->subMinute()]);
    expect(fn () => app(Payment::class)->start(BayarOnline::TYPE, (string) $o->id, null))->toThrow(PaymentException::class);
});

it('marks the order paid when Midtrans settles and flags money that arrives too late', function () {
    Notification::fake();
    $manajer = shopUser('manajer-toko');
    $o = pesanOnline($this);
    $trx = Transaction::query()->sole();

    app(BayarOnline::class)->paid((string) $o->id, $trx);

    $o->refresh();
    expect($o->status)->toBe(Order::DIBAYAR)->and($o->dibayar)->toBe(115000)
        ->and($o->histories()->reorder('id', 'desc')->first()->catatan)->toContain($trx->order_id);
    Notification::assertSentTo($manajer, PembayaranOnline::class, fn (PembayaranOnline $n) => ! $n->terlambat);

    // money for an expired order: recorded, status unchanged, staff warned
    $late = pesanOnline($this, 1);
    app(Pesanan::class)->ubahStatus($late, Order::KEDALUWARSA, null, 'sistem');
    app(BayarOnline::class)->paid((string) $late->id, new Transaction(['order_id' => 'DK-LATE', 'amount' => 65000]));

    $late->refresh();
    expect($late->status)->toBe(Order::KEDALUWARSA)->and($late->dibayar)->toBe(65000)
        ->and($late->histories()->reorder('id', 'desc')->first()->catatan)->toContain('DK-LATE');
    Notification::assertSentTo($manajer, PembayaranOnline::class, fn (PembayaranOnline $n) => $n->terlambat && $n->nomor === $late->nomor);
});

it('keeps an order open while its online payment is pending', function () {
    $o = pesanOnline($this);
    $o->update(['batas_bayar_at' => now()->subMinute()]);
    $trx = Transaction::query()->sole();

    expect(app(Pesanan::class)->kedaluwarsakan())->toBe(0);

    $trx->update(['expires_at' => now()->subMinutes(20)]);
    expect(app(Pesanan::class)->kedaluwarsakan())->toBe(1)->and($o->refresh()->status)->toBe(Order::KEDALUWARSA);
});
