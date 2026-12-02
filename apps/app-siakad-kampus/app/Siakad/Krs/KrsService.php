<?php

declare(strict_types=1);

namespace App\Siakad\Krs;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Contracts\KrsRequirement;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Krs\Models\KrsDetail;
use App\Siakad\Krs\Notifications\KrsDiajukan;
use App\Siakad\Krs\Notifications\KrsDiputuskan;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Audit\Audit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * KRS rules and workflow (spec 20 §7): draf → diajukan → disetujui / dikembalikan.
 * Callers check permissions with Akses; this class checks the academic rules.
 */
class KrsService
{
    public function __construct(private readonly Rekap $rekap) {}

    /** The student's KRS for the term, created as a draft when missing. */
    public function forMahasiswa(Mahasiswa $mahasiswa, Semester $semester): Krs
    {
        $krs = Krs::withoutDataScope()->firstOrNew(['mahasiswa_id' => $mahasiswa->id, 'semester_id' => $semester->id]);
        if (! $krs->exists) {
            $batas = $this->batasSks($mahasiswa, $semester);
            $krs->fill(['prodi_id' => $mahasiswa->prodi_id, 'user_id' => $mahasiswa->user_id, 'dosen_wali_id' => $mahasiswa->dosen_wali_id,
                'batas_sks' => $batas['sks'], 'ips_lalu' => $batas['ips']])->save();
        }

        return $krs;
    }

    /**
     * Max SKS: from the previous IPS (Settings → Akademik → KRS), or — first term /
     * no grades — the curriculum package of the student's current term.
     *
     * @return array{sks: int, ips: float|null, basis: 'ips'|'paket'|'bawaan', semester_ke: int}
     */
    public function batasSks(Mahasiswa $mahasiswa, Semester $semester): array
    {
        $ke = $this->semesterKe($mahasiswa, $semester);
        $ips = $this->rekap->ipsSebelum($mahasiswa, $semester);
        if ($ips !== null) {
            foreach (self::tiers() as [$min, $sks]) {
                if ($ips >= $min) {
                    return ['sks' => $sks, 'ips' => $ips, 'basis' => 'ips', 'semester_ke' => $ke];
                }
            }
        }

        $paket = $mahasiswa->kurikulum_id === null ? 0 : (int) DB::table('sia_kurikulum_mk as km')
            ->join('sia_mata_kuliah as mk', 'mk.id', '=', 'km.mata_kuliah_id')
            ->where('km.kurikulum_id', $mahasiswa->kurikulum_id)->where('km.semester', $ke)->sum('mk.sks');

        return $paket > 0
            ? ['sks' => $paket, 'ips' => $ips, 'basis' => 'paket', 'semester_ke' => $ke]
            : ['sks' => (int) setting('akademik.krs.sks_bawaan', 20), 'ips' => $ips, 'basis' => 'bawaan', 'semester_ke' => $ke];
    }

    /** @return list<array{0: float, 1: int}> [min IPS, max SKS], highest first */
    public static function tiers(): array
    {
        $tiers = self::parseTiers((string) setting('akademik.krs.batas_sks', '')) ?? self::parseTiers(self::DEFAULT_TIERS);

        return $tiers ?? [];
    }

    public const DEFAULT_TIERS = "3.00=24\n2.50=21\n2.00=18\n0=15";

    /** @return list<array{0: float, 1: int}>|null null when the text is invalid */
    public static function parseTiers(string $text): ?array
    {
        $tiers = [];
        foreach (preg_split('/[\r\n,;]+/', trim($text)) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (! preg_match('/^\s*(\d(?:[.,]\d{1,2})?)\s*=\s*(\d{1,2})\s*$/', $line, $m)) {
                return null;
            }
            $tiers[] = [(float) str_replace(',', '.', $m[1]), (int) $m[2]];
        }
        usort($tiers, fn ($a, $b) => $b[0] <=> $a[0]);

        return $tiers === [] ? null : $tiers;
    }

    /** 1-based regular term number of the student in $semester (short terms count with the preceding even term). */
    public function semesterKe(Mahasiswa $mahasiswa, Semester $semester): int
    {
        $index = fn (int $tahun, int $jenis) => $tahun * 2 + ($jenis === Semester::GANJIL ? 0 : 1);
        $masuk = $mahasiswa->semesterMasuk;
        $start = $masuk !== null ? $index($masuk->tahun, $masuk->jenis) : $index((int) $mahasiswa->angkatan, Semester::GANJIL);

        return max(1, $index($semester->tahun, $semester->jenis) - $start + 1);
    }

    /**
     * Classes the student may choose from in the term (their program).
     *
     * @return Collection<int, Kelas>
     */
    public function ditawarkan(Krs $krs): Collection
    {
        return Kelas::withoutDataScope()->where('semester_id', $krs->semester_id)->where('prodi_id', $krs->prodi_id)
            ->with(['mataKuliah.prasyarat', 'jadwal.ruang', 'dosen'])
            ->withCount(['peserta'])
            ->get()->sortBy(fn (Kelas $k) => $k->mataKuliah?->kode.' '.$k->nama)->values();
    }

    public function add(Krs $krs, Kelas $kelas): KrsDetail
    {
        return DB::transaction(function () use ($krs, $kelas) {
            $kelas = Kelas::withoutDataScope()->whereKey($kelas->id)->lockForUpdate()->firstOrFail();
            $mk = MataKuliah::withoutDataScope()->with('prasyarat')->findOrFail($kelas->mata_kuliah_id);
            $mahasiswa = $krs->mahasiswa ?? throw new KrsException(__('siakad::siakad.krs.err.no_student'));

            if ($kelas->semester_id !== $krs->semester_id || $kelas->prodi_id !== $krs->prodi_id) {
                throw new KrsException(__('siakad::siakad.krs.err.not_offered'));
            }
            if ($mahasiswa->status !== 'aktif') {
                throw new KrsException(__('siakad::siakad.krs.err.not_active'));
            }
            if ($krs->detail()->where('mata_kuliah_id', $mk->id)->exists()) {
                throw new KrsException(__('siakad::siakad.krs.err.same_course', ['mk' => $mk->label()]));
            }
            if ($kelas->kuota !== null && KrsDetail::query()->where('kelas_id', $kelas->id)->count() >= $kelas->kuota) {
                throw new KrsException(__('siakad::siakad.krs.err.full', ['kelas' => $kelas->label()]));
            }
            $total = $krs->totalSks() + $mk->sks;
            if ($total > $krs->batas_sks) {
                throw new KrsException(__('siakad::siakad.krs.err.sks', ['total' => $total, 'batas' => $krs->batas_sks]));
            }
            foreach ($mk->prasyarat as $pra) {
                $minimal = (string) ($pra->pivot?->getAttribute('nilai_minimal') ?? 'C');
                if (! $this->rekap->lulus($mahasiswa, $pra->id, $minimal)) {
                    throw new KrsException(__('siakad::siakad.krs.err.prasyarat', ['mk' => $pra->label(), 'nilai' => $minimal]));
                }
            }
            if (($clash = $this->clash($krs, $kelas)) !== null) {
                throw new KrsException($clash);
            }

            return $krs->detail()->create(['kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'sks' => $mk->sks]);
        });
    }

    /** First schedule clash between $kelas and the classes already in the KRS. */
    private function clash(Krs $krs, Kelas $kelas): ?string
    {
        $taken = $krs->detail()->pluck('kelas_id')->all();
        if ($taken === []) {
            return null;
        }

        foreach ($kelas->jadwal()->get() as $slot) {
            $other = Jadwal::overlapping($krs->semester_id, $slot->hari, $slot->jam_mulai, $slot->jam_selesai)->whereIn('kelas_id', $taken)->first();
            if ($other !== null) {
                return __('siakad::siakad.krs.err.clash', ['kelas' => $other->kelas?->label(), 'waktu' => $other->waktu()]);
            }
        }

        return null;
    }

    public function remove(Krs $krs, int $detailId): void
    {
        $krs->detail()->whereKey($detailId)->delete();
    }

    /** Student submits; goes straight to approved when advisor approval is turned off. */
    public function submit(Krs $krs): void
    {
        $mahasiswa = $krs->mahasiswa ?? throw new KrsException(__('siakad::siakad.krs.err.no_student'));
        $semester = $krs->semester ?? throw new KrsException(__('siakad::siakad.krs.err.no_semester'));

        if (! $krs->isOpen()) {
            throw new KrsException(__('siakad::siakad.krs.err.not_open'));
        }
        if ($mahasiswa->status !== 'aktif') {
            throw new KrsException(__('siakad::siakad.krs.err.not_active'));
        }
        $total = $krs->totalSks();
        if ($total === 0) {
            throw new KrsException(__('siakad::siakad.krs.err.empty'));
        }
        if ($total > $krs->batas_sks) {
            throw new KrsException(__('siakad::siakad.krs.err.sks', ['total' => $total, 'batas' => $krs->batas_sks]));
        }
        /** @var iterable<KrsRequirement> $requirements */
        $requirements = app()->tagged(KrsRequirement::TAG);
        foreach ($requirements as $requirement) {
            if (($message = $requirement->failure($mahasiswa, $semester)) !== null) {
                throw new KrsException($message);
            }
        }

        $krs->forceFill(['status' => Krs::DIAJUKAN, 'diajukan_at' => now(), 'dosen_wali_id' => $mahasiswa->dosen_wali_id, 'catatan' => null])->save();
        Audit::record('siakad.krs.submitted', log: 'siakad', subject: $krs);

        if (! (bool) setting('akademik.krs.persetujuan_wali', true)) {
            $this->approve($krs, null, null);

            return;
        }

        $wali = $mahasiswa->dosenWali?->user;
        if ($wali !== null && method_exists($wali, 'notify')) {
            $wali->notify(new KrsDiajukan($krs->id, $mahasiswa->nama, $mahasiswa->nim, $semester->name()));
        }
    }

    /** Student takes a submission back before it is decided. */
    public function withdraw(Krs $krs): void
    {
        if ($krs->status !== Krs::DIAJUKAN) {
            throw new KrsException(__('siakad::siakad.krs.err.not_submitted'));
        }
        $krs->forceFill(['status' => Krs::DRAF, 'diajukan_at' => null])->save();
        Audit::record('siakad.krs.withdrawn', log: 'siakad', subject: $krs);
    }

    /** Batal-tambah: an approved KRS goes back to draft during the revision window. */
    public function reopen(Krs $krs): void
    {
        if ($krs->status !== Krs::DISETUJUI || $krs->semester === null || ! Periode::revisi($krs->semester)) {
            throw new KrsException(__('siakad::siakad.krs.err.no_revision'));
        }
        $krs->forceFill(['status' => Krs::DRAF, 'disetujui_at' => null, 'disetujui_oleh' => null])->save();
        Audit::record('siakad.krs.reopened', log: 'siakad', subject: $krs);
    }

    public function approve(Krs $krs, ?Model $by, ?string $catatan): void
    {
        if ($krs->status !== Krs::DIAJUKAN) {
            throw new KrsException(__('siakad::siakad.krs.err.not_submitted'));
        }
        $krs->forceFill(['status' => Krs::DISETUJUI, 'disetujui_at' => now(), 'disetujui_oleh' => $by?->getKey(), 'catatan' => $this->note($catatan)])->save();
        Audit::record('siakad.krs.approved', log: 'siakad', subject: $krs);
        $this->notifyStudent($krs, true);
    }

    public function return(Krs $krs, ?Model $by, string $catatan): void
    {
        if ($krs->status !== Krs::DIAJUKAN) {
            throw new KrsException(__('siakad::siakad.krs.err.not_submitted'));
        }
        if (trim($catatan) === '') {
            throw new KrsException(__('siakad::siakad.krs.err.note_required'));
        }
        $krs->forceFill(['status' => Krs::DIKEMBALIKAN, 'catatan' => $this->note($catatan), 'disetujui_oleh' => $by?->getKey()])->save();
        Audit::record('siakad.krs.returned', log: 'siakad', subject: $krs, properties: ['catatan' => $krs->catatan]);
        $this->notifyStudent($krs, false);
    }

    private function note(?string $catatan): ?string
    {
        $catatan = trim((string) $catatan);

        return $catatan === '' ? null : mb_substr($catatan, 0, 1000);
    }

    private function notifyStudent(Krs $krs, bool $approved): void
    {
        $user = $krs->mahasiswa?->user;
        if ($user !== null && method_exists($user, 'notify')) {
            $user->notify(new KrsDiputuskan($krs->id, $approved, (string) $krs->semester?->name(), $krs->catatan));
        }
    }
}
