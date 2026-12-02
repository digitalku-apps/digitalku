<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan;

use App\Siakad\Keuangan\Models\Pembayaran;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Receipt (printable HTML) and transfer proof download; owner or finance staff in scope. */
class KeuanganController
{
    public function kuitansi(int $pembayaran): View
    {
        $p = $this->find($pembayaran);
        abort_unless($p->status === Pembayaran::DITERIMA, 404);
        $tagihan = $p->tagihan?->load(['mahasiswa.prodi', 'semester']);
        abort_if($tagihan === null, 404);

        return view('siakad::print.kuitansi', ['p' => $p, 'tagihan' => $tagihan]);
    }

    public function bukti(int $pembayaran): StreamedResponse
    {
        $p = $this->find($pembayaran);
        abort_if($p->bukti_path === null || ! Storage::disk(Kasir::DISK)->exists($p->bukti_path), 404);

        return Storage::disk(Kasir::DISK)->response($p->bukti_path);
    }

    private function find(int $id): Pembayaran
    {
        $p = Pembayaran::withoutDataScope()->findOrFail($id);
        abort_unless(app(Akses::class)->canViewPembayaran(auth()->user(), $p), 403);

        return $p;
    }
}
