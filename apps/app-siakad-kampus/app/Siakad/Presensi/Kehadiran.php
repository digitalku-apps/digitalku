<?php

declare(strict_types=1);

namespace App\Siakad\Presensi;

use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Presensi\Models\Pertemuan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Participants, attendance recap and the exam-eligibility rule (spec 20 §8).
 *
 * Percentage = "hadir" ÷ lecture meetings held (jenis "kuliah"; UTS/UAS
 * meetings are recorded but not counted). A missing record counts as absent.
 * Izin/sakit are shown separately but do not count as present.
 *
 * Hook for the exam / grades feature: memenuhiSyaratUjian() and tidakMemenuhi().
 */
class Kehadiran
{
    /**
     * Class participants = students whose KRS for the term is approved.
     *
     * @return Collection<int, Mahasiswa>
     */
    public function peserta(Kelas $kelas): Collection
    {
        return Mahasiswa::withoutDataScope()
            ->whereIn('id', DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')
                ->where('d.kelas_id', $kelas->id)->where('k.status', Krs::DISETUJUI)->select('k.mahasiswa_id'))
            ->orderBy('nim')->get();
    }

    public function isPeserta(Kelas $kelas, int $mahasiswaId): bool
    {
        return DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')
            ->where('d.kelas_id', $kelas->id)->where('k.status', Krs::DISETUJUI)->where('k.mahasiswa_id', $mahasiswaId)->exists();
    }

    /** Minimum attendance in percent (Settings → Akademik → Perkuliahan). */
    public static function minimal(): int
    {
        return (int) setting('akademik.perkuliahan.kehadiran_minimal', 75);
    }

    /**
     * Recap per participant.
     *
     * @return Collection<int, array{mahasiswa: Mahasiswa, hadir: int, izin: int, sakit: int, alpa: int, persen: float|null, memenuhi: bool}>
     */
    public function rekap(Kelas $kelas): Collection
    {
        $held = $this->pertemuanKuliah($kelas);
        $counts = DB::table('sia_presensi as p')->join('sia_pertemuan as t', 't.id', '=', 'p.pertemuan_id')
            ->where('t.kelas_id', $kelas->id)->where('t.jenis', 'kuliah')
            ->groupBy('p.mahasiswa_id', 'p.status')->selectRaw('p.mahasiswa_id, p.status, COUNT(*) as n')->get()
            ->groupBy('mahasiswa_id');

        return $this->peserta($kelas)->map(function (Mahasiswa $m) use ($counts, $held) {
            $c = collect($counts->get($m->id, []))->pluck('n', 'status')->map(fn ($n) => (int) $n);
            $hadir = (int) $c->get('hadir', 0);
            $persen = $held > 0 ? round($hadir / $held * 100, 1) : null;

            return [
                'mahasiswa' => $m, 'hadir' => $hadir, 'izin' => (int) $c->get('izin', 0), 'sakit' => (int) $c->get('sakit', 0),
                'alpa' => $held - $hadir - (int) $c->get('izin', 0) - (int) $c->get('sakit', 0),
                'persen' => $persen, 'memenuhi' => $persen === null || $persen >= self::minimal(),
            ];
        })->values();
    }

    /** Percent present of one student in a class (null = no lecture held yet). */
    public function persen(Mahasiswa $mahasiswa, Kelas $kelas): ?float
    {
        $held = $this->pertemuanKuliah($kelas);
        if ($held === 0) {
            return null;
        }
        $hadir = DB::table('sia_presensi as p')->join('sia_pertemuan as t', 't.id', '=', 'p.pertemuan_id')
            ->where('t.kelas_id', $kelas->id)->where('t.jenis', 'kuliah')->where('p.mahasiswa_id', $mahasiswa->id)->where('p.status', 'hadir')->count();

        return round($hadir / $held * 100, 1);
    }

    /** Exam eligibility (UAS): participant and attendance ≥ minimum. No lectures yet = eligible. */
    public function memenuhiSyaratUjian(Mahasiswa $mahasiswa, Kelas $kelas): bool
    {
        if (! $this->isPeserta($kelas, $mahasiswa->id)) {
            return false;
        }
        $persen = $this->persen($mahasiswa, $kelas);

        return $persen === null || $persen >= self::minimal();
    }

    /** @return Collection<int, Mahasiswa> participants below the minimum */
    public function tidakMemenuhi(Kelas $kelas): Collection
    {
        return $this->rekap($kelas)->reject(fn (array $r) => $r['memenuhi'])->map(fn (array $r) => $r['mahasiswa'])->values();
    }

    public function pertemuanKuliah(Kelas $kelas): int
    {
        return Pertemuan::query()->where('kelas_id', $kelas->id)->where('jenis', 'kuliah')->count();
    }

    /** Planned meetings: sum of the lecturers' plans, or the default (Settings). */
    public function rencana(Kelas $kelas): int
    {
        $sum = (int) DB::table('sia_kelas_dosen')->where('kelas_id', $kelas->id)->sum('rencana_pertemuan');

        return $sum > 0 ? $sum : (int) setting('akademik.perkuliahan.pertemuan', 16);
    }
}
