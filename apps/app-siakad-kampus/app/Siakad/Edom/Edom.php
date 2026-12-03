<?php

declare(strict_types=1);

namespace App\Siakad\Edom;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Edom\Models\Pertanyaan;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lecturer evaluation by students (EDOM). A student rates every lecturer of
 * each class in their approved KRS of the active term, once. Who filled in
 * (sia_edom_isi) is stored apart from the answers (sia_edom_respon), so
 * results cannot be traced back to a student; results are only shown once a
 * class–lecturer pair has enough respondents.
 */
class Edom
{
    public const SKALA = [1, 2, 3, 4, 5];

    public static function aktif(): bool
    {
        return (bool) setting('akademik.edom.aktif', false);
    }

    /** KHS of the active term stays hidden until the student has filled in every questionnaire. */
    public static function wajibSebelumKhs(): bool
    {
        return self::aktif() && (bool) setting('akademik.edom.wajib_khs', false);
    }

    public static function minimalResponden(): int
    {
        return max(1, (int) setting('akademik.edom.minimal_responden', 3));
    }

    /**
     * Questionnaires of a student in a term: every lecturer of every class in the approved KRS.
     *
     * @return Collection<int, Tugas>
     */
    public function tugas(Mahasiswa $mahasiswa, Semester $semester): Collection
    {
        $done = DB::table('sia_edom_isi')->where('mahasiswa_id', $mahasiswa->id)->where('semester_id', $semester->id)
            ->get(['kelas_id', 'dosen_id'])->map(fn ($r) => $r->kelas_id.'-'.$r->dosen_id)->flip();

        return DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')
            ->join('sia_kelas as c', 'c.id', '=', 'd.kelas_id')->join('sia_mata_kuliah as mk', 'mk.id', '=', 'c.mata_kuliah_id')
            ->join('sia_kelas_dosen as kd', 'kd.kelas_id', '=', 'c.id')->join('sia_dosen as ds', 'ds.id', '=', 'kd.dosen_id')
            ->where('k.mahasiswa_id', $mahasiswa->id)->where('k.semester_id', $semester->id)->where('k.status', Krs::DISETUJUI)
            ->orderBy('mk.kode')->orderBy('ds.nama')
            ->get(['c.id as kelas_id', 'c.nama as kelas', 'mk.kode', 'mk.nama as mk_nama', 'ds.id as dosen_id', 'ds.nama as dosen'])
            ->map(fn ($r) => new Tugas(
                kelas_id: (int) $r->kelas_id,
                kelas: (string) $r->kelas,
                mata_kuliah: $r->kode.' — '.self::nama((string) $r->mk_nama),
                dosen_id: (int) $r->dosen_id,
                dosen: (string) $r->dosen,
                sudah: $done->has($r->kelas_id.'-'.$r->dosen_id),
            ))->values();
    }

    public function belum(Mahasiswa $mahasiswa, Semester $semester): int
    {
        return $this->tugas($mahasiswa, $semester)->where('sudah', false)->count();
    }

    public function kunciKhs(Mahasiswa $mahasiswa, Semester $semester): bool
    {
        return self::wajibSebelumKhs() && Semester::active()?->id === $semester->id && $this->belum($mahasiswa, $semester) > 0;
    }

    /**
     * Save one questionnaire.
     *
     * @param  array<int|string, mixed>  $jawaban  question id → 1..5
     *
     * @throws ValidationException
     */
    public function simpan(Mahasiswa $mahasiswa, int $kelasId, int $dosenId, array $jawaban, ?string $saran): void
    {
        $semester = Semester::active();
        $tugas = $semester !== null ? $this->tugas($mahasiswa, $semester)->first(fn ($t) => $t->kelas_id === $kelasId && $t->dosen_id === $dosenId) : null;
        if (! self::aktif() || $tugas === null) {
            throw ValidationException::withMessages(['jawaban' => __('siakad::siakad.edom.not_available')]);
        }
        if ($tugas->sudah) {
            throw ValidationException::withMessages(['jawaban' => __('siakad::siakad.edom.already')]);
        }

        $clean = [];
        $errors = [];
        foreach (Pertanyaan::query()->aktif()->pluck('id') as $id) {
            $value = $jawaban[$id] ?? null;
            if (! is_numeric($value) || ! in_array((int) $value, self::SKALA, true)) {
                $errors['jawaban.'.$id] = __('siakad::siakad.edom.answer_required');

                continue;
            }
            $clean[(string) $id] = (int) $value;
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $saran = $saran !== null && trim($saran) !== '' ? mb_substr(trim($saran), 0, 2000) : null;
        $kelas = Kelas::withoutDataScope()->findOrFail($kelasId);

        DB::transaction(function () use ($mahasiswa, $semester, $kelas, $dosenId, $clean, $saran) {
            DB::table('sia_edom_isi')->insert(['semester_id' => $semester->id, 'kelas_id' => $kelas->id, 'dosen_id' => $dosenId,
                'mahasiswa_id' => $mahasiswa->id, 'tanggal' => now()->toDateString()]);
            DB::table('sia_edom_respon')->insert(['semester_id' => $semester->id, 'kelas_id' => $kelas->id, 'dosen_id' => $dosenId,
                'prodi_id' => $kelas->prodi_id, 'jawaban' => json_encode($clean), 'saran' => $saran]);
        });
    }

    /**
     * Results per class–lecturer pair of a term.
     *
     * @param  list<int>|null  $kelasIds  limit to these classes (null = all)
     * @return Collection<int, Hasil>
     */
    public function hasil(Semester $semester, ?array $kelasIds = null, ?int $dosenId = null): Collection
    {
        $min = self::minimalResponden();
        $pairs = DB::table('sia_kelas_dosen as kd')->join('sia_kelas as c', 'c.id', '=', 'kd.kelas_id')
            ->join('sia_mata_kuliah as mk', 'mk.id', '=', 'c.mata_kuliah_id')->join('sia_dosen as ds', 'ds.id', '=', 'kd.dosen_id')
            ->where('c.semester_id', $semester->id)
            ->when($kelasIds !== null, fn ($q) => $q->whereIn('c.id', $kelasIds))
            ->when($dosenId !== null, fn ($q) => $q->where('kd.dosen_id', $dosenId))
            ->orderBy('ds.nama')->orderBy('mk.kode')
            ->get(['c.id as kelas_id', 'c.nama as kelas', 'c.prodi_id', 'mk.kode', 'mk.nama as mk_nama', 'ds.id as dosen_id', 'ds.nama as dosen']);

        $respon = DB::table('sia_edom_respon')->where('semester_id', $semester->id)
            ->whereIn('kelas_id', $pairs->pluck('kelas_id')->unique()->all())->get(['kelas_id', 'dosen_id', 'jawaban', 'saran'])
            ->groupBy(fn ($r) => $r->kelas_id.'-'.$r->dosen_id);
        $peserta = DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')->where('k.status', Krs::DISETUJUI)
            ->whereIn('d.kelas_id', $pairs->pluck('kelas_id')->unique()->all())->groupBy('d.kelas_id')
            ->selectRaw('d.kelas_id, count(*) as n')->pluck('n', 'kelas_id');

        return $pairs->map(function ($p) use ($respon, $peserta, $min) {
            $rows = $respon->get($p->kelas_id.'-'.$p->dosen_id, collect());
            $n = $rows->count();
            $cukup = $n >= $min;
            $per = [];
            if ($cukup) {
                $sum = [];
                foreach ($rows as $r) {
                    foreach ((array) json_decode((string) $r->jawaban, true) as $q => $v) {
                        $sum[(int) $q][] = (int) $v;
                    }
                }
                foreach ($sum as $q => $values) {
                    $per[$q] = round(array_sum($values) / count($values), 2);
                }
            }

            return new Hasil(
                kelas_id: (int) $p->kelas_id, kelas: (string) $p->kelas, mata_kuliah: $p->kode.' — '.self::nama((string) $p->mk_nama),
                prodi_id: (int) $p->prodi_id, dosen_id: (int) $p->dosen_id, dosen: (string) $p->dosen,
                responden: $n, peserta: (int) ($peserta[$p->kelas_id] ?? 0), cukup: $cukup,
                rata: $cukup && $per !== [] ? round(array_sum($per) / count($per), 2) : null,
                per_pertanyaan: $per,
                saran: $cukup ? $rows->pluck('saran')->filter()->map(fn ($v) => (string) $v)->shuffle()->values()->all() : [],
            );
        })->values();
    }

    private static function nama(string $json): string
    {
        $names = json_decode($json, true);

        return is_array($names) ? (string) ($names[app()->getLocale()] ?? $names['id'] ?? reset($names)) : $json;
    }
}
