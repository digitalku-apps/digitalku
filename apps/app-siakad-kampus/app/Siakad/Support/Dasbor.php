<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Akses;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Presensi\Models\Pertemuan;
use Digitalku\Core\Access\Scopes\DataScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Figures for the Siakad dashboard widgets. Staff figures go through the
 * data scope (a kaprodi only counts their program); personal figures only
 * read the signed-in student's or lecturer's own records.
 */
class Dasbor
{
    /** @return array{semester: ?Semester, mahasiswa: int, dosen: int, kelas: int, krs_diajukan: int, krs_disetujui: int, nilai_terkunci: int, per_status: array<string, int>, per_angkatan: array<int, array{aktif: int, cuti: int}>} */
    public function akademik(): array
    {
        $semester = Semester::active();

        return [
            'semester' => $semester,
            'mahasiswa' => Mahasiswa::query()->where('status', 'aktif')->count(),
            'dosen' => Dosen::query()->where('status', 'aktif')->count(),
            'kelas' => $semester === null ? 0 : Kelas::query()->where('semester_id', $semester->id)->count(),
            'krs_diajukan' => $semester === null ? 0 : Krs::query()->where('semester_id', $semester->id)->where('status', Krs::DIAJUKAN)->count(),
            'krs_disetujui' => $semester === null ? 0 : Krs::query()->where('semester_id', $semester->id)->where('status', Krs::DISETUJUI)->count(),
            'nilai_terkunci' => $semester === null ? 0 : Kelas::query()->where('semester_id', $semester->id)->whereNotNull('nilai_dikunci_at')->count(),
            'per_status' => Mahasiswa::query()->toBase()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all(),
            'per_angkatan' => $this->perAngkatan(),
        ];
    }

    /** @return array<int, array{aktif: int, cuti: int}> latest six intake years, active and on leave */
    private function perAngkatan(): array
    {
        $rows = Mahasiswa::query()->toBase()->whereIn('status', ['aktif', 'cuti'])->selectRaw('angkatan, status, COUNT(*) as n')
            ->groupBy('angkatan', 'status')->get();
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->angkatan] ??= ['aktif' => 0, 'cuti' => 0];
            $out[(int) $r->angkatan][(string) $r->status] = (int) $r->n;
        }
        krsort($out);

        return array_slice($out, 0, 6, true);
    }

    /** @return array{terbuka: int, sisa: float, menunggu: int, semester_total: float, semester_dibayar: float} */
    public function keuangan(): array
    {
        $open = Tagihan::query()->whereIn('status', [Tagihan::BELUM, Tagihan::SEBAGIAN]);
        $semester = Semester::active();
        $term = Tagihan::query()->where('status', '!=', Tagihan::BATAL)->where('semester_id', $semester === null ? 0 : $semester->id)
            ->selectRaw('COALESCE(SUM(total), 0) as total, COALESCE(SUM(dibayar), 0) as dibayar')->first();

        return [
            'semester_total' => round((float) $term?->getAttribute('total'), 2),
            'semester_dibayar' => round((float) $term?->getAttribute('dibayar'), 2),
            'terbuka' => (clone $open)->count(),
            'sisa' => round((float) (clone $open)->selectRaw('COALESCE(SUM(total - dibayar), 0) as sisa')->value('sisa'), 2),
            'menunggu' => Pembayaran::query()->where('status', Pembayaran::MENUNGGU)->count(),
        ];
    }

    /** @return array{dosen: Dosen, semester: ?Semester, kelas: int, belum_dikunci: int, presensi_kosong: int, perwalian: int, hari_ini: Collection<int, Jadwal>}|null */
    public function mengajar(?Model $user): ?array
    {
        $dosen = app(Akses::class)->dosenOf($user);
        if ($dosen === null) {
            return null;
        }
        $semester = Semester::active();
        $kelas = $semester === null ? collect() : Kelas::withoutDataScope()->where('semester_id', $semester->id)
            ->whereHas('dosen', fn ($q) => $q->whereKey($dosen->id))->get(['id', 'nilai_dikunci_at']);
        $kelasIds = $kelas->pluck('id');

        return [
            'dosen' => $dosen,
            'semester' => $semester,
            'kelas' => $kelasIds->count(),
            'belum_dikunci' => $kelas->whereNull('nilai_dikunci_at')->count(),
            // Meetings opened without any attendance marked yet.
            'presensi_kosong' => $kelasIds->isEmpty() ? 0 : Pertemuan::query()->withoutGlobalScopes()->whereIn('kelas_id', $kelasIds->all())
                ->whereDoesntHave('presensi', fn ($q) => $q->withoutGlobalScopes())->count(),
            'perwalian' => $semester === null ? 0 : Krs::withoutDataScope()->where('semester_id', $semester->id)->where('status', Krs::DIAJUKAN)
                ->whereHas('mahasiswa', fn ($q) => $q->withoutGlobalScope(DataScope::class)->where('dosen_wali_id', $dosen->id))->count(),
            'hari_ini' => $this->jadwalHariIni($kelasIds),
        ];
    }

    /** @return array{mahasiswa: Mahasiswa, semester: ?Semester, krs: ?Krs, ipk: float|null, sks: int, sisa: float, hari_ini: Collection<int, Jadwal>}|null */
    public function mahasiswa(?Model $user): ?array
    {
        $mahasiswa = app(Akses::class)->mahasiswaOf($user);
        if ($mahasiswa === null) {
            return null;
        }
        $semester = Semester::active();
        $krs = $semester === null ? null : Krs::withoutDataScope()->where('mahasiswa_id', $mahasiswa->id)->where('semester_id', $semester->id)->first();
        $ipk = app(Rekap::class)->ipk($mahasiswa);
        $sisa = Tagihan::withoutDataScope()->where('mahasiswa_id', $mahasiswa->id)->where('user_id', $user?->getKey())
            ->whereIn('status', [Tagihan::BELUM, Tagihan::SEBAGIAN])->get()->sum(fn (Tagihan $t) => $t->sisa());

        return [
            'mahasiswa' => $mahasiswa,
            'semester' => $semester,
            'krs' => $krs,
            'ipk' => $ipk['ipk'],
            'sks' => $ipk['sks'],
            'sisa' => (float) $sisa,
            'hari_ini' => $this->jadwalHariIni($krs === null ? collect() : $krs->detail()->pluck('kelas_id')),
        ];
    }

    /**
     * @param  Collection<int, mixed>  $kelasIds
     * @return Collection<int, Jadwal>
     */
    private function jadwalHariIni(Collection $kelasIds): Collection
    {
        if ($kelasIds->isEmpty()) {
            return collect();
        }

        return Jadwal::query()->whereIn('kelas_id', $kelasIds->all())->where('hari', now()->dayOfWeekIso)
            ->with(['kelas' => fn ($q) => $q->withoutGlobalScope(DataScope::class)->with('mataKuliah'), 'ruang'])->orderBy('jam_mulai')->get();
    }
}
