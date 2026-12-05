<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Pembayaran;

use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\OrderItem;
use App\Shop\Pesanan\Pesanan;
use Digitalku\Core\Modules\ModuleManager;
use Digitalku\Modules\Payment\Contracts\PayableResolver;
use Digitalku\Modules\Payment\Models\Transaction;
use Digitalku\Modules\Payment\Payable;
use Digitalku\Modules\Payment\PayableItem;
use Digitalku\Modules\Payment\Payment;
use Digitalku\Modules\Payment\PaymentException;
use Illuminate\Contracts\Auth\Authenticatable;
use Throwable;

/**
 * Online payment of a shop order through module-payment (Midtrans, spec 30 §7).
 * Who may pay: the customer who owns the order, or whoever opened its secret
 * link in this session. The amount is what is still owed; the payment window
 * never outlives the order's payment deadline.
 */
class BayarOnline implements PayableResolver
{
    public const TYPE = 'shop.order';

    /** Session key: ids of orders whose secret link was opened. */
    public const AKSES = 'shop.pesanan.akses';

    public function __construct(private readonly Pesanan $pesanan) {}

    /** module-payment installed, enabled and configured. */
    public static function tersedia(): bool
    {
        if (! class_exists(Payment::class)) {
            return false;
        }
        try {
            return app(ModuleManager::class)->isEnabled('payment') && app(Payment::class)->enabled();
        } catch (Throwable) {
            return false;
        }
    }

    /** Remember that this session opened the order's secret link. */
    public static function izinkan(Order $o): void
    {
        $ids = array_values(array_unique([...array_slice((array) session(self::AKSES, []), -19), $o->id]));
        session([self::AKSES => $ids]);
    }

    public static function bolehBayar(Order $o): bool
    {
        return $o->kanal === 'online' && $o->status === Order::MENUNGGU_BAYAR && $o->metode_bayar === Order::ONLINE
            && $o->sisaBayar() > 0 && ($o->batas_bayar_at === null || $o->batas_bayar_at->isFuture());
    }

    /**
     * Start or continue paying. Returns the gateway URL to redirect to.
     *
     * @throws PaymentException
     */
    public static function mulai(Order $o): string
    {
        self::izinkan($o);
        // No user: Transaction.user_id points at staff users, not customers.
        $trx = app(Payment::class)->start(self::TYPE, (string) $o->id, null);

        return (string) $trx->redirect_url;
    }

    /** Latest online transaction of the order, if any. */
    public static function transaksi(Order $o): ?Transaction
    {
        if (! class_exists(Transaction::class)) {
            return null;
        }

        return rescue(fn () => app(Payment::class)->latest(self::TYPE, (string) $o->id), null, false);
    }

    public function resolve(string $payableId, ?Authenticatable $user): ?Payable
    {
        $o = Order::query()->with('items')->find((int) $payableId);
        if ($o === null || ! self::bolehBayar($o) || ! $this->punyaAkses($o)) {
            return null;
        }
        $sisa = $o->sisaBayar();

        return new Payable(
            amount: $sisa,
            description: __('shop::shop.pesanan.bayar_online_deskripsi', ['nomor' => $o->nomor]),
            returnUrl: $o->url(),
            customerName: $o->nama,
            customerEmail: $o->email,
            customerPhone: $o->telepon,
            items: $this->rincian($o, $sisa),
            expiresAt: $o->batas_bayar_at,
        );
    }

    public function paid(string $payableId, Transaction $transaction): void
    {
        $o = Order::query()->find((int) $payableId);
        if ($o !== null) {
            $this->pesanan->bayarOnline($o, (int) $transaction->amount, 'Midtrans '.$transaction->order_id);
        }
    }

    private function punyaAkses(Order $o): bool
    {
        if ($o->customer_id !== null && Pelanggan::current()?->id === $o->customer_id) {
            return true;
        }

        return in_array($o->id, (array) session(self::AKSES, []), true);
    }

    /**
     * Item lines when they add up exactly (nothing paid yet, no discount or tax); else one line.
     *
     * @return list<PayableItem>
     */
    private function rincian(Order $o, int $sisa): array
    {
        if ($o->dibayar > 0 || $o->diskon > 0 || $o->pajak > 0) {
            return [];
        }
        $items = $o->items->map(fn (OrderItem $i) => new PayableItem(
            mb_substr($i->nama.($i->varian !== null ? ' ('.$i->varian.')' : ''), 0, 50), $i->harga, $i->qty, mb_substr($i->sku, 0, 50),
        ))->values()->all();
        if ($o->ongkir > 0) {
            $items[] = new PayableItem(mb_substr(__('shop::shop.pesanan.ongkir').' '.($o->pengiriman_label ?? ''), 0, 50), $o->ongkir, 1, 'ongkir');
        }
        $total = array_sum(array_map(fn (PayableItem $i) => $i->total(), $items));

        return $total === $sisa ? $items : [];
    }
}
