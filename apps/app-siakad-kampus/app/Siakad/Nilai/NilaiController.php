<?php

declare(strict_types=1);

namespace App\Siakad\Nilai;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Edom\Edom;
use App\Siakad\Krs\Akses as KrsAkses;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** KHS per term and cumulative transcript; own (students) or a student's (advisor / staff in scope). */
class NilaiController
{
    public function khs(Request $request, ?int $mahasiswa = null): View
    {
        $m = $this->resolve($mahasiswa);
        $semesters = Semester::query()->whereIn('id', Krs::withoutDataScope()->where('mahasiswa_id', $m->id)->where('status', Krs::DISETUJUI)->select('semester_id'))
            ->orderByDesc('kode')->get();
        $semester = $semesters->firstWhere('id', (int) $request->query('semester')) ?? $semesters->first();
        $rekap = app(Rekap::class);
        // Own KHS of the active term waits for the lecturer questionnaires when the campus requires it.
        $edomBelum = $mahasiswa === null && $semester !== null && app(Edom::class)->kunciKhs($m, $semester) ? app(Edom::class)->belum($m, $semester) : 0;

        // Every course of the approved KRS; grades only when published (locked).
        $courses = $semester === null ? collect() : DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')
            ->join('sia_kelas as c', 'c.id', '=', 'd.kelas_id')->join('sia_mata_kuliah as mk', 'mk.id', '=', 'd.mata_kuliah_id')
            ->where('k.mahasiswa_id', $m->id)->where('k.semester_id', $semester->id)->where('k.status', Krs::DISETUJUI)
            ->orderBy('mk.kode')
            ->get(['d.id', 'mk.kode', 'mk.nama', 'd.sks', 'c.nilai_dikunci_at', 'd.nilai_angka', 'd.nilai_huruf', 'd.bobot'])
            ->map(function ($r) use ($edomBelum) {
                $published = $edomBelum === 0 && $r->nilai_dikunci_at !== null && $r->nilai_huruf !== null;

                return (object) ['kode' => $r->kode, 'nama' => $this->nama($r->nama), 'sks' => (int) $r->sks, 'published' => $published,
                    'huruf' => $published ? $r->nilai_huruf : null, 'bobot' => $published ? (float) $r->bobot : null];
            });

        return view($request->boolean('cetak') ? 'siakad::print.khs' : 'siakad::admin.khs', [
            'mahasiswa' => $m->load('prodi', 'dosenWali'), 'semesters' => $semesters, 'semester' => $semester, 'courses' => $courses,
            'ips' => $semester && $edomBelum === 0 ? $rekap->ips($m, $semester) : null,
            'ipk' => $edomBelum === 0 ? $rekap->ipk($m) : $this->ipkSebelumAktif($m), 'own' => $mahasiswa === null, 'edomBelum' => $edomBelum,
        ]);
    }

    public function transkrip(Request $request, ?int $mahasiswa = null): View
    {
        $m = $this->resolve($mahasiswa);
        $rekap = app(Rekap::class);
        $aktif = Semester::active();
        $edomBelum = $mahasiswa === null && $aktif !== null && app(Edom::class)->kunciKhs($m, $aktif) ? app(Edom::class)->belum($m, $aktif) : 0;
        // Until the questionnaires are done, the transcript stops at the term before the active one.
        $sebelum = $edomBelum > 0 ? $this->semesterSebelum($aktif) : null;
        $rows = $edomBelum > 0 ? ($sebelum ? $rekap->transkrip($m, $sebelum) : collect()) : $rekap->transkrip($m);

        return view($request->boolean('cetak') ? 'siakad::print.transkrip' : 'siakad::admin.transkrip', [
            'mahasiswa' => $m->load('prodi'), 'rows' => $rows, 'ipk' => $edomBelum > 0 ? $this->ipkSebelumAktif($m) : $rekap->ipk($m),
            'own' => $mahasiswa === null, 'edomBelum' => $edomBelum,
            'aturan' => Rekap::aturanMengulang(), 'hanyaLulus' => Rekap::hanyaLulus(),
        ]);
    }

    /** @return array{ipk: float|null, sks: int, sks_ipk: int} */
    private function ipkSebelumAktif(Mahasiswa $m): array
    {
        $sebelum = $this->semesterSebelum(Semester::active());

        return $sebelum ? app(Rekap::class)->ipk($m, $sebelum) : ['ipk' => null, 'sks' => 0, 'sks_ipk' => 0];
    }

    private function semesterSebelum(?Semester $semester): ?Semester
    {
        return $semester === null ? null : Semester::query()->where('kode', '<', $semester->kode)->orderByDesc('kode')->first();
    }

    private function resolve(?int $id): Mahasiswa
    {
        $user = auth()->user();
        if ($id === null) {
            abort_unless($user?->can('siakad.nilai.self') ?? false, 403);
            $m = app(KrsAkses::class)->mahasiswaOf($user);
            abort_if($m === null, 404);

            return $m;
        }
        $m = Mahasiswa::withoutDataScope()->findOrFail($id);
        abort_unless(app(Akses::class)->canViewMahasiswa($user, $m), 403);

        return $m;
    }

    private function nama(string $json): string
    {
        $names = json_decode($json, true);

        return is_array($names) ? (string) ($names[app()->getLocale()] ?? $names['id'] ?? reset($names)) : $json;
    }
}
