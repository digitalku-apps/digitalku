<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Online;

use App\Siakad\Keuangan\Akses;
use App\Siakad\Keuangan\Kasir;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use Digitalku\Modules\Payment\Contracts\PayableResolver;
use Digitalku\Modules\Payment\Models\Transaction;
use Digitalku\Modules\Payment\Payable;
use Digitalku\Modules\Payment\PayableItem;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Students pay their own open bill online (Midtrans via module-payment). The amount is what is still owed
 * minus transfer proofs waiting for verification; the gateway's confirmation records an accepted payment.
 */
class TagihanPayable implements PayableResolver
{
    public const TYPE = 'siakad.tagihan';

    public function __construct(private readonly Akses $akses, private readonly Kasir $kasir) {}

    public function resolve(string $payableId, ?Authenticatable $user): ?Payable
    {
        $tagihan = Tagihan::withoutDataScope()->with('mahasiswa')->find((int) $payableId);
        if ($tagihan === null || ! $user instanceof Model || ! $this->akses->canUpload($user, $tagihan)) {
            return null;
        }
        $amount = self::jumlah($tagihan);
        if ($amount <= 0) {
            return null;
        }
        $m = $tagihan->mahasiswa;

        return new Payable(
            amount: $amount,
            description: __('siakad::siakad.keuangan.online_description', ['nomor' => $tagihan->nomor]),
            returnUrl: route('dk.siakad.admin.keuangan.tagihan.show', $tagihan->id),
            customerName: $m->nama ?? null,
            customerEmail: $m->email ?? null,
            customerPhone: $m->telepon ?? null,
            items: [new PayableItem(mb_substr(__('siakad::siakad.keuangan.bill').' '.$tagihan->nomor, 0, 50), $amount, 1, $tagihan->nomor)],
        );
    }

    public function paid(string $payableId, Transaction $transaction): void
    {
        $tagihan = Tagihan::withoutDataScope()->lockForUpdate()->find((int) $payableId);
        if ($tagihan !== null) {
            $this->kasir->catatOnline($tagihan, (int) $transaction->amount, 'Midtrans '.$transaction->order_id);
        }
    }

    /** Whole rupiah still to pay online. */
    public static function jumlah(Tagihan $tagihan): int
    {
        $menunggu = (float) $tagihan->pembayaran()->where('status', Pembayaran::MENUNGGU)->sum('jumlah');

        return (int) floor(max(0, $tagihan->sisa() - $menunggu));
    }
}
