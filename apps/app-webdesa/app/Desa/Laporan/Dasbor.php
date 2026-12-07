<?php

declare(strict_types=1);

namespace App\Desa\Laporan;

use App\Desa\Kabar\Models\Agenda;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Situs\Situs;
use App\Desa\Surat\Models\Surat;
use Illuminate\Support\Carbon;

/** Numbers for the village dashboard widgets. */
class Dasbor
{
    /** @return array{surat_diajukan: int, surat_ttd: int, pengaduan_baru: int, penduduk: int} */
    public function layanan(): array
    {
        return [
            'surat_diajukan' => Surat::query()->whereIn('status', [Surat::DIAJUKAN, Surat::DIPROSES])->count(),
            'surat_ttd' => Surat::query()->where('status', Surat::MENUNGGU_TTD)->count(),
            'pengaduan_baru' => Pengaduan::query()->where('status', Pengaduan::BARU)->count(),
            'penduduk' => Penduduk::query()->hidup()->count(),
        ];
    }

    /** @return array{terbit_bulan_ini: int, draf: int, agenda: list<array{judul: string, mulai: string|null}>} */
    public function konten(): array
    {
        $awal = Carbon::now(Situs::zona())->startOfMonth()->utc();

        return [
            'terbit_bulan_ini' => Kabar::query()->tayang()->where('diterbitkan_at', '>=', $awal)->count(),
            'draf' => Kabar::query()->where('status', Kabar::DRAF)->count(),
            'agenda' => Agenda::query()->mendatang()->orderBy('mulai')->limit(3)->get()
                ->map(fn (Agenda $a) => ['judul' => $a->judul, 'mulai' => Situs::waktu($a->mulai)])->all(),
        ];
    }
}
