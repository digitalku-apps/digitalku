<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Livewire;

use App\Models\User;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\PaymentProof;
use App\Shop\Pesanan\Pembayaran\BayarOnline;
use App\Shop\Pesanan\Pengiriman\Resi;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Pesanan\PesananException;
use App\Shop\Pesanan\Transfer;
use Digitalku\Modules\Shipping\ShippingException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin order page: items, buyer, payment receipts, status changes, tracking number, notes. */
class PesananDetail extends Component
{
    #[Locked]
    public int $orderId;

    public string $statusBaru = '';

    public string $catatanStatus = '';

    public string $resi = '';

    public string $catatanAdmin = '';

    public string $alasanTolak = '';

    public function mount(int $orderId): void
    {
        abort_unless(auth()->user()?->can('shop.pesanan.view') ?? false, 403);
        $this->orderId = $orderId;
        $o = $this->order();
        $this->resi = (string) $o->resi;
        $this->catatanAdmin = (string) $o->catatan_admin;
    }

    public function ubahStatus(Pesanan $pesanan): void
    {
        $o = $this->order();
        $this->validate([
            'statusBaru' => ['required', 'in:'.implode(',', $this->pilihanStatus($o))],
            'catatanStatus' => ['nullable', 'string', 'max:500'],
            'resi' => [$this->statusBaru === Order::DIKIRIM && $o->perluKirim() ? 'required' : 'nullable', 'string', 'max:100'],
        ], [], ['statusBaru' => __('shop::shop.pesanan.status_baru'), 'resi' => __('shop::shop.pesanan.resi')]);

        if ($this->statusBaru === Order::DIKIRIM && $this->resi !== '') {
            $o->forceFill(['resi' => trim($this->resi)])->save();
        }
        $this->jalankan(fn () => $pesanan->ubahStatus($o, $this->statusBaru, $this->catatanStatus !== '' ? $this->catatanStatus : null, 'admin', $this->user()));
        $this->reset('statusBaru', 'catatanStatus');
    }

    public function simpanCatatan(): void
    {
        $this->authorizeUpdate();
        $this->validate(['catatanAdmin' => ['nullable', 'string', 'max:2000'], 'resi' => ['nullable', 'string', 'max:100']]);
        $this->order()->forceFill(['catatan_admin' => $this->catatanAdmin !== '' ? $this->catatanAdmin : null, 'resi' => $this->resi !== '' ? trim($this->resi) : null])->save();
        $this->dispatch('dk-toast', message: __('shop::shop.pesanan.tersimpan'), type: 'success');
    }

    public function buatResi(Resi $resi): void
    {
        $this->authorizeUpdate();
        $o = $this->order();
        if (! $resi->bisaDibuat($o)) {
            return;
        }
        try {
            $this->resi = $resi->buat($o);
            $this->dispatch('dk-toast', message: __('shop::shop.pesanan.resi_dibuat', ['resi' => $this->resi]), type: 'success');
        } catch (ShippingException $e) {
            $this->dispatch('dk-toast', message: $e->getMessage(), type: 'danger');
        }
    }

    public function terimaBukti(int $id, Transfer $transfer): void
    {
        $proof = $this->proof($id);
        $this->jalankan(fn () => $transfer->terima($proof, $this->user()), __('shop::shop.pesanan.bukti_diterima'));
    }

    public function tolakBukti(int $id, Transfer $transfer): void
    {
        $proof = $this->proof($id);
        $this->validate(['alasanTolak' => ['required', 'string', 'max:500']], [], ['alasanTolak' => __('shop::shop.pesanan.alasan_tolak')]);
        $this->jalankan(fn () => $transfer->tolak($proof, $this->user(), $this->alasanTolak), __('shop::shop.pesanan.bukti_ditolak'));
        $this->reset('alasanTolak');
    }

    public function unduhBukti(int $id): StreamedResponse
    {
        $proof = $this->order()->proofs()->findOrFail($id);

        return Storage::disk(PaymentProof::DISK)->download($proof->path, 'bukti-'.$proof->id.'.'.pathinfo($proof->path, PATHINFO_EXTENSION));
    }

    /** @return list<string> next statuses this user may choose */
    public function pilihanStatus(Order $o): array
    {
        $user = $this->user();
        if (! $user->can('shop.pesanan.update')) {
            return [];
        }

        return array_values(array_filter(Order::ALUR[$o->status] ?? [], fn (string $s) => match ($s) {
            Order::KEDALUWARSA => false, // only the scheduler
            Order::DIBATALKAN, Order::DIKEMBALIKAN => $user->can('shop.pesanan.cancel'),
            Order::SELESAI => $o->status === Order::DIKIRIM || ! $o->perluKirim(), // shipped orders pass "dikirim"
            default => true,
        }));
    }

    public function render(): View
    {
        $o = $this->order()->load(['items', 'histories.user', 'proofs.pemeriksa', 'customer', 'payments', 'returns', 'user']);

        return view('shop::livewire.pesanan-detail', [
            'o' => $o,
            'pilihan' => $this->pilihanStatus($o),
            'canUpdate' => $this->user()->can('shop.pesanan.update'),
            'bisaResi' => app(Resi::class)->bisaDibuat($o),
            'lacak' => app(Resi::class)->lacak($o),
            'online' => $o->metode_bayar === Order::ONLINE ? BayarOnline::transaksi($o) : null,
        ]);
    }

    private function jalankan(callable $fn, ?string $pesan = null): void
    {
        $this->authorizeUpdate();
        try {
            $fn();
            $this->dispatch('dk-toast', message: $pesan ?? __('shop::shop.pesanan.tersimpan'), type: 'success');
        } catch (PesananException $e) {
            $this->dispatch('dk-toast', message: $e->getMessage(), type: 'danger');
        }
    }

    private function authorizeUpdate(): void
    {
        abort_unless($this->user()->can('shop.pesanan.update'), 403);
    }

    private function proof(int $id): PaymentProof
    {
        $this->authorizeUpdate();

        return $this->order()->proofs()->findOrFail($id);
    }

    private function order(): Order
    {
        return Order::query()->findOrFail($this->orderId);
    }

    private function user(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User, 403);

        return $u;
    }
}
