<?php

declare(strict_types=1);

namespace App\Siakad\Tracer;

use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Tracer\Models\Tracer;
use Illuminate\Database\Eloquent\Builder;

/** Tracer study summary within the user's data scope, optionally per program and graduation year. */
class Rekap
{
    /**
     * @return array{alumni: int, responden: int, respon_rate: float|null, status: array<string, int>, terserap: float|null,
     *     tunggu_rata: float|null, tunggu_6: float|null, kesesuaian: array<int, int>, sesuai: float|null}
     */
    public function hitung(?int $prodiId = null, ?int $tahunLulus = null): array
    {
        $alumni = Mahasiswa::query()->where('status', 'lulus')
            ->when($prodiId, fn (Builder $q) => $q->where('prodi_id', $prodiId))
            ->when($tahunLulus, fn (Builder $q) => $q->whereYear('tanggal_lulus', (int) $tahunLulus));
        $ids = (clone $alumni)->pluck('id');
        $rows = Tracer::query()->whereIn('mahasiswa_id', $ids)->get(['status', 'waktu_tunggu', 'kesesuaian']);
        $n = $rows->count();
        $pct = fn (int $part, int $whole) => $whole > 0 ? round($part * 100 / $whole, 1) : null;
        $berkarya = $rows->whereIn('status', Tracer::BERKARYA);
        $tunggu = $berkarya->whereNotNull('waktu_tunggu')->pluck('waktu_tunggu');
        $nilaiSesuai = $berkarya->whereNotNull('kesesuaian');

        return [
            'alumni' => $ids->count(),
            'responden' => $n,
            'respon_rate' => $pct($n, $ids->count()),
            'status' => collect(Tracer::STATUS)->mapWithKeys(fn ($s) => [$s => $rows->where('status', $s)->count()])->all(),
            'terserap' => $pct($rows->whereIn('status', Tracer::TERSERAP)->count(), $n),
            'tunggu_rata' => $tunggu->isNotEmpty() ? round((float) $tunggu->avg(), 1) : null,
            'tunggu_6' => $pct($tunggu->filter(fn ($m) => $m <= 6)->count(), $tunggu->count()),
            'kesesuaian' => collect(range(5, 1))->mapWithKeys(fn ($k) => [$k => $nilaiSesuai->where('kesesuaian', $k)->count()])->all(),
            'sesuai' => $pct($nilaiSesuai->where('kesesuaian', '>=', 4)->count(), $nilaiSesuai->count()),
        ];
    }
}
