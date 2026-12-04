<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Wisuda\Models\Periode;
use App\Siakad\Wisuda\Models\Peserta;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Graduation registration, approval and yudisium (spec 22 §3). */
class Wisuda
{
    public function __construct(private readonly Rekap $rekap) {}

    /**
     * Requirements for graduation, each with whether it is met and the figures shown to the student.
     *
     * @return array<string, array{ok: bool, nilai: string, syarat: string}>
     */
    public function syarat(Mahasiswa $m): array
    {
        $ipk = $this->rekap->ipk($m);
        $sksLulus = (int) (Prodi::withoutDataScope()->whereKey($m->prodi_id)->value('sks_lulus') ?? 144);
        $minIpk = $this->ipkMinimal();
        $syarat = [
            'status' => ['ok' => $m->status === 'aktif', 'nilai' => __('siakad::siakad.mahasiswa.status_list.'.$m->status), 'syarat' => __('siakad::siakad.mahasiswa.status_list.aktif')],
            'sks' => ['ok' => $ipk['sks'] >= $sksLulus, 'nilai' => (string) $ipk['sks'], 'syarat' => '≥ '.$sksLulus],
            'ipk' => ['ok' => $ipk['ipk'] !== null && $ipk['ipk'] >= $minIpk, 'nilai' => $ipk['ipk'] !== null ? number_format($ipk['ipk'], 2) : '—', 'syarat' => '≥ '.number_format($minIpk, 2)],
        ];
        if ((bool) setting('akademik.wisuda.wajib_lunas', true)) {
            $terbuka = Tagihan::withoutDataScope()->where('mahasiswa_id', $m->id)->whereIn('status', [Tagihan::BELUM, Tagihan::SEBAGIAN])->count();
            $syarat['tagihan'] = ['ok' => $terbuka === 0, 'nilai' => (string) $terbuka, 'syarat' => '0'];
        }

        return $syarat;
    }

    public function memenuhi(Mahasiswa $m): bool
    {
        return collect($this->syarat($m))->every(fn (array $s) => $s['ok']);
    }

    /** The student's latest graduation application (any status), if any. */
    public function pengajuan(Mahasiswa $m): ?Peserta
    {
        return Peserta::withoutDataScope()->with('periode')->where('mahasiswa_id', $m->id)->latest('id')->first();
    }

    public function daftar(Mahasiswa $m, Periode $periode, string $judul): Peserta
    {
        $judul = trim($judul);
        if ($judul === '' || mb_strlen($judul) > 500) {
            throw ValidationException::withMessages(['judul' => __('validation.required', ['attribute' => __('siakad::siakad.wisuda.judul_ta')])]);
        }
        if (! $periode->aktif || now()->lt($periode->daftar_mulai->startOfDay()) || now()->gt($periode->daftar_selesai->endOfDay())) {
            throw ValidationException::withMessages(['judul' => __('siakad::siakad.wisuda.closed')]);
        }
        if (! $this->memenuhi($m)) {
            throw ValidationException::withMessages(['judul' => __('siakad::siakad.wisuda.not_eligible')]);
        }
        $lain = Peserta::withoutDataScope()->where('mahasiswa_id', $m->id)->where('status', '!=', Peserta::DITOLAK)->first();
        if ($lain !== null) {
            throw ValidationException::withMessages(['judul' => __('siakad::siakad.wisuda.already_registered')]);
        }
        $ipk = $this->rekap->ipk($m);

        // A refused application in the same period is sent again.
        return Peserta::withoutDataScope()->updateOrCreate(['periode_id' => $periode->id, 'mahasiswa_id' => $m->id], [
            'prodi_id' => $m->prodi_id, 'user_id' => $m->user_id, 'status' => Peserta::DIAJUKAN, 'judul_ta' => $judul,
            'ipk' => $ipk['ipk'], 'sks' => $ipk['sks'], 'predikat' => self::predikat($ipk['ipk']), 'catatan' => null,
        ]);
    }

    public function putuskan(Peserta $p, string $status, ?string $catatan = null): void
    {
        if ($p->sudahYudisium() || ! in_array($status, [Peserta::DISETUJUI, Peserta::DITOLAK], true)) {
            throw ValidationException::withMessages(['status' => __('siakad::siakad.wisuda.wrong_status')]);
        }
        $catatan = $catatan !== null && trim($catatan) !== '' ? mb_substr(trim($catatan), 0, 2000) : null;
        $p->forceFill(['status' => $status, 'catatan' => $catatan])->save();
    }

    /**
     * Yudisium: every approved participant of the period (within the user's scope) not yet graduated gets the decree,
     * final GPA and predicate, and becomes a graduate.
     *
     * @param  list<int>|null  $ids  limit to these participants
     * @return int number of graduates
     */
    public function yudisium(Periode $periode, string $nomorSk, Carbon $tanggal, ?array $ids = null): int
    {
        $nomorSk = trim($nomorSk);
        $peserta = Peserta::query()->with('mahasiswa')->where('periode_id', $periode->id)->where('status', Peserta::DISETUJUI)
            ->whereNull('tanggal_yudisium')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->get();

        DB::transaction(function () use ($peserta, $nomorSk, $tanggal, $periode) {
            foreach ($peserta as $p) {
                $m = $p->mahasiswa;
                if ($m === null) {
                    continue;
                }
                $ipk = $this->rekap->ipk($m);
                $p->forceFill(['ipk' => $ipk['ipk'], 'sks' => $ipk['sks'], 'predikat' => self::predikat($ipk['ipk']),
                    'nomor_sk' => $nomorSk, 'tanggal_yudisium' => $tanggal->toDateString()])->save();
                $m->forceFill(['nomor_sk_yudisium' => $nomorSk, 'tanggal_sk_yudisium' => $tanggal->toDateString()])->save();
                if ($m->status !== 'lulus') {
                    $m->changeStatus('lulus', __('siakad::siakad.wisuda.status_note', ['periode' => $periode->nama, 'sk' => $nomorSk]), $tanggal->toDateString());
                }
            }
        });

        return $peserta->count();
    }

    /** Graduation predicate from the GPA (SN-Dikti, undergraduate): > 3.50 with honours, 3.01–3.50 very satisfactory, 2.76–3.00 satisfactory. */
    public static function predikat(?float $ipk): ?string
    {
        return match (true) {
            $ipk === null => null,
            $ipk > 3.50 => 'dengan_pujian',
            $ipk > 3.00 => 'sangat_memuaskan',
            $ipk >= 2.76 => 'memuaskan',
            default => null,
        };
    }

    public function ipkMinimal(): float
    {
        return max(0.0, min(4.0, (float) setting('akademik.wisuda.ipk_minimal', 2.00)));
    }
}
