<?php

declare(strict_types=1);

namespace App\Siakad\Krs;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Akademik\Skala;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Grade summaries from approved KRS rows that already have a grade
 * (IPS, IPK with the best grade of repeated courses — spec 20 §9).
 */
class Rekap
{
    /** Approved, graded rows of a student. */
    private function graded(int $mahasiswaId): Builder
    {
        return DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')
            ->join('sia_semester as s', 's.id', '=', 'k.semester_id')
            ->where('k.mahasiswa_id', $mahasiswaId)->where('k.status', Krs::DISETUJUI)->whereNotNull('d.bobot');
    }

    /** IPS of the latest graded term before $before (null = no grades yet). */
    public function ipsSebelum(Mahasiswa $mahasiswa, Semester $before): ?float
    {
        $last = $this->graded($mahasiswa->id)->where('s.kode', '<', $before->kode)->max('s.kode');
        if ($last === null) {
            return null;
        }

        $row = $this->graded($mahasiswa->id)->where('s.kode', $last)->selectRaw('SUM(d.bobot * d.sks) as mutu, SUM(d.sks) as sks')->first();

        return $row && (int) $row->sks > 0 ? round((float) $row->mutu / (int) $row->sks, 2) : null;
    }

    /** @return array{ipk: float|null, sks: int} over all graded courses, best grade per course */
    public function ipk(Mahasiswa $mahasiswa): array
    {
        $best = [];
        foreach ($this->graded($mahasiswa->id)->get(['d.mata_kuliah_id', 'd.sks', 'd.bobot']) as $row) {
            $id = (int) $row->mata_kuliah_id;
            if (! isset($best[$id]) || (float) $row->bobot > $best[$id]['bobot']) {
                $best[$id] = ['bobot' => (float) $row->bobot, 'sks' => (int) $row->sks];
            }
        }

        $sks = array_sum(array_column($best, 'sks'));
        $mutu = array_sum(array_map(fn ($b) => $b['bobot'] * $b['sks'], $best));

        return ['ipk' => $sks > 0 ? round($mutu / $sks, 2) : null, 'sks' => $sks];
    }

    /** Has the student passed the course with at least the given letter grade? */
    public function lulus(Mahasiswa $mahasiswa, int $mataKuliahId, string $minimal): bool
    {
        return $this->graded($mahasiswa->id)->where('d.mata_kuliah_id', $mataKuliahId)->where('d.bobot', '>=', Skala::bobot($minimal))->exists();
    }
}
