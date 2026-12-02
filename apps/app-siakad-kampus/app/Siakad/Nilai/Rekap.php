<?php

declare(strict_types=1);

namespace App\Siakad\Nilai;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Akademik\Skala;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Grade summaries (spec 20 §9) from published grades only: approved KRS rows
 * of classes whose grades are locked. Used by KHS, transcript and KRS rules.
 *
 * - IPS = Σ(weight × SKS) / Σ SKS of a term; IPK over the transcript.
 * - Repeated course: best or latest grade (Settings → Akademik → Nilai).
 * - By default every graded course counts (spec §9). Optional setting
 *   "only passed credits" (off by default) leaves failed courses out of
 *   IPS/IPK; passed = weight ≥ weight of the program's pass grade.
 */
class Rekap
{
    /**
     * @return Collection<int, BarisNilai>
     */
    public function rows(Mahasiswa $mahasiswa, ?int $semesterId = null): Collection
    {
        $minimal = $this->bobotLulus($mahasiswa);

        return DB::table('sia_krs_detail as d')
            ->join('sia_krs as k', 'k.id', '=', 'd.krs_id')
            ->join('sia_kelas as c', 'c.id', '=', 'd.kelas_id')
            ->join('sia_semester as s', 's.id', '=', 'k.semester_id')
            ->join('sia_mata_kuliah as m', 'm.id', '=', 'd.mata_kuliah_id')
            ->where('k.mahasiswa_id', $mahasiswa->id)->where('k.status', Krs::DISETUJUI)
            ->whereNotNull('c.nilai_dikunci_at')->whereNotNull('d.bobot')
            ->when($semesterId !== null, fn ($q) => $q->where('k.semester_id', $semesterId))
            ->orderBy('s.kode')->orderBy('m.kode')
            ->get(['d.id as detail_id', 'd.mata_kuliah_id', 'm.kode', 'm.nama', 'd.sks', 'd.nilai_angka', 'd.nilai_huruf', 'd.bobot', 'k.semester_id', 's.kode as semester_kode'])
            ->map(fn (object $r) => new BarisNilai(
                detail_id: (int) $r->detail_id,
                mata_kuliah_id: (int) $r->mata_kuliah_id,
                kode: (string) $r->kode,
                nama: (string) $r->nama,
                sks: (int) $r->sks,
                nilai_angka: $r->nilai_angka === null ? null : (float) $r->nilai_angka,
                nilai_huruf: (string) $r->nilai_huruf,
                bobot: (float) $r->bobot,
                semester_id: (int) $r->semester_id,
                semester_kode: (string) $r->semester_kode,
                lulus: (float) $r->bobot + 1e-9 >= $minimal,
            ));
    }

    public static function hanyaLulus(): bool
    {
        return (bool) setting('akademik.nilai.ipk_hanya_lulus', false);
    }

    /** 'terbaik' | 'terakhir' */
    public static function aturanMengulang(): string
    {
        return setting('akademik.nilai.mengulang', 'terbaik') === 'terakhir' ? 'terakhir' : 'terbaik';
    }

    /**
     * @param  Collection<int, BarisNilai>  $rows
     * @return array{ip: float|null, sks: int}
     */
    private function ip(Collection $rows): array
    {
        $counted = self::hanyaLulus() ? $rows->where('lulus', true) : $rows;
        $sks = (int) $counted->sum('sks');

        return ['ip' => $sks > 0 ? round($counted->sum(fn ($r) => $r->bobot * $r->sks) / $sks, 2) : null, 'sks' => $sks];
    }

    /** @return array{ip: float|null, sks: int, sks_lulus: int} IPS of one term */
    public function ips(Mahasiswa $mahasiswa, Semester $semester): array
    {
        $rows = $this->rows($mahasiswa, $semester->id);

        return $this->ip($rows) + ['sks_lulus' => (int) $rows->where('lulus', true)->sum('sks')];
    }

    /** IPS of the latest graded term before $before (null = no published grades yet). */
    public function ipsSebelum(Mahasiswa $mahasiswa, Semester $before): ?float
    {
        $rows = $this->rows($mahasiswa)->filter(fn ($r) => $r->semester_kode < $before->kode);
        if ($rows->isEmpty()) {
            return null;
        }

        return $this->ip($rows->where('semester_kode', $rows->max('semester_kode')))['ip'];
    }

    /**
     * One row per course, chosen by the repeat rule (optionally as of the end of term $sampai).
     *
     * @return Collection<int, BarisNilai>
     */
    public function transkrip(Mahasiswa $mahasiswa, ?Semester $sampai = null): Collection
    {
        $terakhir = self::aturanMengulang() === 'terakhir';
        $rows = $this->rows($mahasiswa);
        if ($sampai !== null) {
            $rows = $rows->filter(fn (BarisNilai $r) => $r->semester_kode <= $sampai->kode);
        }

        $chosen = [];
        foreach ($rows->groupBy('mata_kuliah_id') as $attempts) {
            $sorted = $terakhir
                ? $attempts->sortBy('semester_kode')->reverse()
                : $attempts->sortBy([['bobot', 'desc'], ['semester_kode', 'desc']]);
            $chosen[] = $sorted->firstOrFail();
        }

        return collect($chosen)->sortBy('kode')->values();
    }

    /** @return array{ipk: float|null, sks: int, sks_ipk: int} sks = passed credits; $sampai = as of the end of that term */
    public function ipk(Mahasiswa $mahasiswa, ?Semester $sampai = null): array
    {
        $rows = $this->transkrip($mahasiswa, $sampai);
        $ip = $this->ip($rows);

        return ['ipk' => $ip['ip'], 'sks' => (int) $rows->where('lulus', true)->sum('sks'), 'sks_ipk' => $ip['sks']];
    }

    /** Prerequisite: has the student a published grade for the course of at least $minimal? */
    public function lulus(Mahasiswa $mahasiswa, int $mataKuliahId, string $minimal): bool
    {
        $need = Skala::untuk($mahasiswa->prodi_id)->bobot($minimal);

        return $this->rows($mahasiswa)->where('mata_kuliah_id', $mataKuliahId)->contains(fn ($r) => $r->bobot + 1e-9 >= $need);
    }

    private function bobotLulus(Mahasiswa $mahasiswa): float
    {
        $minimal = (string) (Prodi::withoutDataScope()->whereKey($mahasiswa->prodi_id)->value('nilai_lulus') ?: 'C');

        return Skala::untuk($mahasiswa->prodi_id)->bobot($minimal);
    }
}
