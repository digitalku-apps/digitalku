<?php

declare(strict_types=1);

namespace App\Siakad\Nilai;

use App\Siakad\Akademik\Skala;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Krs\Models\KrsDetail;
use App\Siakad\Nilai\Models\Komponen;
use App\Siakad\Nilai\Models\Nilai;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Presensi\Kehadiran;
use Digitalku\Core\Audit\Audit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Grading of a class (spec 20 §9): components with weights (total 100%),
 * scores per participant, final score and letter from the program's scale,
 * lock & publish, unlock by BAAK with a reason. Every change is audited.
 * Callers check access with Nilai\Akses.
 */
class Penilaian
{
    public const DEFAULT_KOMPONEN = "Kehadiran=10=presensi\nTugas=20\nUTS=30\nUAS=40";

    public function __construct(private readonly Kehadiran $kehadiran) {}

    /** @return list<array{nama: string, bobot: float, sumber: string|null}>|null null when invalid */
    public static function parseKomponen(string $text): ?array
    {
        $rows = [];
        foreach (preg_split('/[\r\n]+/', trim($text)) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (! preg_match('/^\s*([^=]{1,50}?)\s*=\s*(\d{1,3}(?:[.,]\d{1,2})?)\s*(?:=\s*(presensi))?\s*$/u', $line, $m)) {
                return null;
            }
            $rows[] = ['nama' => $m[1], 'bobot' => (float) str_replace(',', '.', $m[2]), 'sumber' => ($m[3] ?? '') !== '' ? 'presensi' : null];
        }

        return $rows !== [] && abs(array_sum(array_column($rows, 'bobot')) - 100) < 0.001 ? $rows : null;
    }

    /** @return Collection<int, Komponen> components, created from Settings on first use */
    public function komponen(Kelas $kelas): Collection
    {
        if (! $kelas->komponen()->exists()) {
            $rows = self::parseKomponen((string) setting('akademik.nilai.komponen', '')) ?? self::parseKomponen(self::DEFAULT_KOMPONEN) ?? [];
            foreach ($rows as $i => $row) {
                $kelas->komponen()->create($row + ['urutan' => $i]);
            }
        }

        return $kelas->komponen()->get();
    }

    /**
     * Replace the components. Allowed while no score is entered and grades are not locked.
     *
     * @param  list<array{nama: string, bobot: float|int|string, sumber?: string|null}>  $rows
     */
    public function setKomponen(Kelas $kelas, array $rows): void
    {
        $this->assertOpen($kelas);
        if ($this->hasScores($kelas)) {
            throw new NilaiException(__('siakad::siakad.nilai.err.has_scores'));
        }
        $rows = array_values(array_filter($rows, fn ($r) => trim((string) $r['nama']) !== '' || (float) $r['bobot'] > 0));
        foreach ($rows as $r) {
            if (trim((string) $r['nama']) === '' || mb_strlen(trim((string) $r['nama'])) > 50 || ! is_numeric($r['bobot']) || (float) $r['bobot'] <= 0) {
                throw new NilaiException(__('siakad::siakad.nilai.err.component_invalid'));
            }
        }
        $total = array_sum(array_map(fn ($r) => (float) $r['bobot'], $rows));
        if ($rows === [] || abs($total - 100) > 0.001) {
            throw new NilaiException(__('siakad::siakad.nilai.err.total', ['total' => rtrim(rtrim(number_format($total, 2, '.', ''), '0'), '.')]));
        }

        DB::transaction(function () use ($kelas, $rows) {
            $kelas->komponen()->delete();
            foreach ($rows as $i => $r) {
                $kelas->komponen()->create(['nama' => trim((string) $r['nama']), 'bobot' => (float) $r['bobot'],
                    'sumber' => ($r['sumber'] ?? null) === 'presensi' ? 'presensi' : null, 'urutan' => $i]);
            }
        });
        Audit::record('siakad.nilai.components', log: 'siakad', subject: $kelas, properties: ['komponen' => $rows]);
    }

    /** @return Collection<int, KrsDetail> rows of approved KRS in the class */
    public function peserta(Kelas $kelas): Collection
    {
        return KrsDetail::query()->where('kelas_id', $kelas->id)
            ->whereHas('krs', fn ($q) => $q->withoutGlobalScopes()->where('status', Krs::DISETUJUI))
            ->with(['krs.mahasiswa'])->get()
            ->sortBy(fn (KrsDetail $d) => $d->krs?->mahasiswa?->nim)->values();
    }

    /**
     * Scores entered so far: detail id → component id → score.
     *
     * @return array<int, array<int, float>>
     */
    public function scores(Kelas $kelas): array
    {
        $out = [];
        foreach (Nilai::query()->whereIn('komponen_id', $kelas->komponen()->select('id'))->get() as $n) {
            $out[$n->krs_detail_id][$n->komponen_id] = (float) $n->nilai;
        }

        return $out;
    }

    /**
     * Final score and letter, or null when a component is still empty.
     *
     * @param  Collection<int, Komponen>  $komponen
     * @param  array<int, float|null>  $values  component id → score (presensi components are filled in here)
     * @return array{angka: float, huruf: string, bobot: float}|null
     */
    public function hitung(Kelas $kelas, Collection $komponen, array $values): ?array
    {
        $total = 0.0;
        foreach ($komponen as $k) {
            $v = $values[$k->id] ?? null;
            if ($v === null) {
                return null;
            }
            $total += $v * (float) $k->bobot / 100;
        }
        $angka = round($total, 2);

        return ['angka' => $angka] + Skala::untuk($kelas->prodi_id)->nilai($angka);
    }

    /** Attendance-based component value for a student (0 when no lecture held yet). */
    public function nilaiPresensi(Kelas $kelas, KrsDetail $detail): float
    {
        $mahasiswa = $detail->krs?->mahasiswa;

        return $mahasiswa === null ? 0.0 : ($this->kehadiran->persen($mahasiswa, $kelas) ?? 0.0);
    }

    /**
     * Save scores (draft). Empty input = not filled yet.
     *
     * @param  array<int|string, array<int|string, mixed>>  $input  detail id → component id → score
     */
    public function simpan(Kelas $kelas, array $input): void
    {
        $this->assertOpen($kelas);
        $komponen = $this->komponen($kelas);
        $before = $this->scores($kelas);

        DB::transaction(function () use ($kelas, $input, $komponen, $before) {
            foreach ($this->peserta($kelas) as $detail) {
                $values = [];
                foreach ($komponen as $k) {
                    if ($k->sumber === 'presensi') {
                        $value = $this->nilaiPresensi($kelas, $detail);
                    } else {
                        $raw = $input[$detail->id][$k->id] ?? null;
                        $value = $raw === null || trim((string) $raw) === '' ? null : str_replace(',', '.', trim((string) $raw));
                        if ($value !== null && (! is_numeric($value) || (float) $value < 0 || (float) $value > 100)) {
                            throw new NilaiException(__('siakad::siakad.nilai.err.score', ['nim' => $detail->krs?->mahasiswa?->nim, 'komponen' => $k->nama]));
                        }
                        $value = $value === null ? null : round((float) $value, 2);
                    }
                    $values[$k->id] = $value;
                    if ($value === null) {
                        Nilai::query()->where('krs_detail_id', $detail->id)->where('komponen_id', $k->id)->delete();
                    } else {
                        Nilai::query()->updateOrCreate(['krs_detail_id' => $detail->id, 'komponen_id' => $k->id], ['nilai' => $value]);
                    }
                }

                $final = $this->hitung($kelas, $komponen, $values);
                $old = ['angka' => $detail->nilai_angka === null ? null : (float) $detail->nilai_angka, 'huruf' => $detail->nilai_huruf, 'komponen' => $before[$detail->id] ?? []];
                $new = ['angka' => $final['angka'] ?? null, 'huruf' => $final['huruf'] ?? null, 'komponen' => array_filter($values, fn ($v) => $v !== null)];
                $detail->forceFill(['nilai_angka' => $final['angka'] ?? null, 'nilai_huruf' => $final['huruf'] ?? null, 'bobot' => $final['bobot'] ?? null])->save();

                if ($old != $new) {
                    Audit::record('siakad.nilai.changed', log: 'siakad', subject: $detail, properties: [
                        'kelas' => $kelas->label(), 'nim' => $detail->krs?->mahasiswa?->nim, 'before' => $old, 'after' => $new,
                    ]);
                }
            }
        });
    }

    /** Lock & publish: every participant must have a final grade. */
    public function kunci(Kelas $kelas, ?Model $by): void
    {
        $this->assertOpen($kelas);
        $komponen = $this->komponen($kelas);
        if (abs($komponen->sum(fn ($k) => (float) $k->bobot) - 100) > 0.001) {
            throw new NilaiException(__('siakad::siakad.nilai.err.total', ['total' => $komponen->sum(fn ($k) => (float) $k->bobot)]));
        }
        $incomplete = $this->peserta($kelas)->filter(fn (KrsDetail $d) => $d->nilai_huruf === null);
        if ($incomplete->isNotEmpty()) {
            throw new NilaiException(__('siakad::siakad.nilai.err.incomplete', ['nim' => $incomplete->map(fn ($d) => $d->krs?->mahasiswa?->nim)->implode(', ')]));
        }
        $kelas->forceFill(['nilai_dikunci_at' => now(), 'nilai_dikunci_oleh' => $by?->getKey()])->save();
        Audit::record('siakad.nilai.locked', log: 'siakad', subject: $kelas);
    }

    /** BAAK reopens a locked class for correction; the reason is kept in the audit log. */
    public function bukaKunci(Kelas $kelas, ?Model $by, string $alasan): void
    {
        if (! $kelas->nilaiTerkunci()) {
            throw new NilaiException(__('siakad::siakad.nilai.err.not_locked'));
        }
        if (trim($alasan) === '') {
            throw new NilaiException(__('siakad::siakad.nilai.err.reason_required'));
        }
        $kelas->forceFill(['nilai_dikunci_at' => null, 'nilai_dikunci_oleh' => null])->save();
        Audit::record('siakad.nilai.unlocked', log: 'siakad', subject: $kelas, properties: ['alasan' => mb_substr(trim($alasan), 0, 500), 'oleh' => $by?->getKey()]);
    }

    public function hasScores(Kelas $kelas): bool
    {
        return Nilai::query()->whereIn('komponen_id', Komponen::query()->where('kelas_id', $kelas->id)->whereNull('sumber')->select('id'))->exists();
    }

    private function assertOpen(Kelas $kelas): void
    {
        if ($kelas->nilaiTerkunci()) {
            throw new NilaiException(__('siakad::siakad.nilai.err.locked'));
        }
    }
}
