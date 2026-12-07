<?php

declare(strict_types=1);

namespace App\Desa\Pengaduan;

use App\Desa\Pengaduan\Models\Pengaduan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin complaint page and the private photos. */
class PengaduanController
{
    public function index(): View
    {
        $jumlah = Pengaduan::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('desa::admin.pengaduan', [
            'baru' => (int) ($jumlah[Pengaduan::BARU] ?? 0),
            'diproses' => (int) ($jumlah[Pengaduan::DIPROSES] ?? 0),
            'selesai' => (int) ($jumlah[Pengaduan::SELESAI] ?? 0),
        ]);
    }

    public function foto(Pengaduan $pengaduan, int $index): StreamedResponse
    {
        $path = $pengaduan->foto[$index] ?? null;
        abort_unless(is_string($path) && Storage::disk(Pengaduan::DISK)->exists($path), 404);

        return Storage::disk(Pengaduan::DISK)->response($path, 'pengaduan-'.$pengaduan->kode.'-'.($index + 1).'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}
