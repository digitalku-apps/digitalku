<?php

declare(strict_types=1);

namespace App\Shop\Pesanan;

use App\Models\User;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\PaymentProof;
use App\Shop\Pesanan\Notifications\BuktiTransferMasuk;
use App\Shop\Support\Rupiah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Manual bank transfer (spec 30 §8): buyer uploads a receipt, staff accept or reject it. */
class Transfer
{
    public function __construct(private readonly Pesanan $pesanan) {}

    /**
     * @param  array{nama_pengirim: string, bank_tujuan?: string|null, jumlah: int, tanggal: string}  $data
     *
     * @throws PesananException
     */
    public function unggah(Order $order, UploadedFile $file, array $data): PaymentProof
    {
        if ($order->status !== Order::MENUNGGU_BAYAR || $order->metode_bayar !== Order::TRANSFER) {
            throw new PesananException(__('shop::shop.pesanan.err.bukti_status'));
        }
        if ($order->proofs()->where('status', PaymentProof::MENUNGGU)->exists()) {
            throw new PesananException(__('shop::shop.pesanan.err.bukti_menunggu'));
        }

        $path = $file->store('shop/bukti/'.$order->id, PaymentProof::DISK);
        $proof = $order->proofs()->create([
            'path' => (string) $path,
            'nama_pengirim' => $data['nama_pengirim'],
            'bank_tujuan' => $data['bank_tujuan'] ?? null,
            'jumlah' => $data['jumlah'],
            'tanggal' => $data['tanggal'],
            'status' => PaymentProof::MENUNGGU,
        ]);
        $this->pesanan->kabariAdmin(new BuktiTransferMasuk($order->id, $order->nomor, Rupiah::format($data['jumlah'])));

        return $proof;
    }

    /** @throws PesananException */
    public function terima(PaymentProof $proof, User $user): void
    {
        DB::transaction(function () use ($proof, $user) {
            $this->periksa($proof, PaymentProof::DITERIMA, null, $user);
            $this->pesanan->ubahStatus($proof->order, Order::DIBAYAR, __('shop::shop.pesanan.bukti_diterima_catatan'), 'admin', $user);
        });
    }

    /** @throws PesananException */
    public function tolak(PaymentProof $proof, User $user, string $alasan): void
    {
        $this->periksa($proof, PaymentProof::DITOLAK, $alasan, $user);
        $this->pesanan->kabariPembeli($proof->order, __('shop::shop.pesanan.bukti_ditolak_catatan', ['alasan' => $alasan]));
    }

    private function periksa(PaymentProof $proof, string $status, ?string $catatan, User $user): void
    {
        if ($proof->status !== PaymentProof::MENUNGGU) {
            throw new PesananException(__('shop::shop.pesanan.err.bukti_sudah'));
        }
        $proof->forceFill(['status' => $status, 'catatan' => $catatan, 'diperiksa_oleh' => $user->id, 'diperiksa_at' => now()])->save();
    }
}
