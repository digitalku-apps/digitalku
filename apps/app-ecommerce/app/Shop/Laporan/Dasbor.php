<?php

declare(strict_types=1);

namespace App\Shop\Laporan;

use App\Shop\Katalog\Models\Variant;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Models\PaymentProof;
use Illuminate\Support\Carbon;

/** Figures for the store's dashboard widgets. */
class Dasbor
{
    public function __construct(private readonly Laporan $laporan) {}

    /** @return array{hari_ini: array{transaksi: int, omzet: int}, kemarin: int, menunggu_bayar: int, perlu_proses: int, perlu_kirim: int, bukti: int} */
    public function pesanan(): array
    {
        $hari = Carbon::now(Laporan::zona())->toDateString();
        $kemarin = Carbon::now(Laporan::zona())->subDay()->toDateString();
        $r = $this->laporan->ringkasan($hari, $hari);
        $status = Order::query()->where('kanal', 'online')->whereIn('status', [Order::MENUNGGU_BAYAR, Order::DIBAYAR, Order::DIPROSES])
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'hari_ini' => ['transaksi' => $r['transaksi'], 'omzet' => $r['omzet']],
            'kemarin' => $this->laporan->ringkasan($kemarin, $kemarin)['omzet'],
            'menunggu_bayar' => (int) ($status[Order::MENUNGGU_BAYAR] ?? 0),
            'perlu_proses' => (int) ($status[Order::DIBAYAR] ?? 0),
            'perlu_kirim' => (int) ($status[Order::DIPROSES] ?? 0),
            'bukti' => PaymentProof::query()->where('status', PaymentProof::MENUNGGU)->count(),
        ];
    }

    /** @return list<array{tanggal: string, transaksi: int, omzet: int}> last 14 days */
    public function grafik(): array
    {
        $now = Carbon::now(Laporan::zona());

        return $this->laporan->harian($now->copy()->subDays(13)->toDateString(), $now->toDateString());
    }

    /** @return array{jumlah: int, daftar: list<array{nama: string, stok: int}>} */
    public function stokMenipis(): array
    {
        $q = Variant::query()->where('kelola_stok', true)->where('aktif', true)->where('stok', '<=', (int) setting('toko.stok.menipis', 5))->whereHas('product');

        return [
            'jumlah' => (clone $q)->count(),
            'daftar' => $q->with(['product', 'values'])->orderBy('stok')->limit(5)->get()->map(fn (Variant $v) => ['nama' => $v->fullName(), 'stok' => $v->stok])->all(),
        ];
    }
}
