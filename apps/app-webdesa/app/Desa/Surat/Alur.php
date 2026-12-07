<?php

declare(strict_types=1);

namespace App\Desa\Surat;

use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Situs\Situs;
use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Models\Surat;
use App\Desa\Surat\Notifications\SuratMasuk;
use App\Desa\Surat\Notifications\SuratMenungguTtd;
use App\Desa\Surat\Notifications\SuratWarga;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Letter workflow (spec 50 §10): diajukan → diproses → [menunggu_ttd] → selesai / ditolak.
 * Status changes are recorded by the audit log (Auditable on Surat).
 */
class Alur
{
    /** Staff are told about new requests at most once an hour (a summary, never one mail per request). */
    private const JEDA_KABAR = 3600;

    public function __construct(private Nomor $nomor, private SuratPdf $pdf) {}

    /**
     * Online request by a verified resident.
     *
     * @param  array<string, mixed>  $isian
     * @param  list<string>  $lampiran  paths on the private disk
     */
    public function ajukan(Penduduk $p, JenisSurat $jenis, array $isian, ?string $email, ?string $telepon, array $lampiran): Surat
    {
        $surat = Surat::query()->create([
            'jenis_id' => $jenis->id, 'penduduk_id' => $p->id, 'sumber' => 'online', 'status' => Surat::DIAJUKAN,
            'isian' => $this->bersihkan($jenis, $isian), 'email' => $email, 'telepon' => $telepon, 'lampiran' => $lampiran ?: null,
        ]);
        if (Cache::add('desa.surat.kabar', true, self::JEDA_KABAR)) {
            $petugas = $this->pemegang('desa.surat.proses');
            if ($petugas->isNotEmpty()) {
                rescue(fn () => Notification::send($petugas, new SuratMasuk(Surat::query()->where('status', Surat::DIAJUKAN)->count())));
            }
        }

        return $surat;
    }

    /**
     * Letter made at the counter: numbered and finished right away.
     *
     * @param  array<string, mixed>  $isian
     */
    public function buatLangsung(Penduduk $p, JenisSurat $jenis, array $isian, User $petugas): Surat
    {
        $this->pastikanKepalaDesa();
        $surat = Surat::query()->create([
            'jenis_id' => $jenis->id, 'penduduk_id' => $p->id, 'sumber' => 'kantor', 'status' => Surat::DIPROSES,
            'isian' => $this->bersihkan($jenis, $isian), 'petugas_id' => $petugas->id,
        ]);

        return $this->terbitkan($surat);
    }

    public function proses(Surat $surat, User $petugas): void
    {
        $this->harus($surat, [Surat::DIAJUKAN]);
        $surat->update(['status' => Surat::DIPROSES, 'petugas_id' => $petugas->id]);
    }

    /** @param  array<string, mixed>  $isian */
    public function ubahIsian(Surat $surat, array $isian): void
    {
        $this->harus($surat, [Surat::DIAJUKAN, Surat::DIPROSES, Surat::MENUNGGU_TTD]);
        $surat->update(['isian' => $this->bersihkan($surat->jenis, $isian)]);
    }

    /** Finish a processed letter, or send it to the village head when the type needs approval. */
    public function selesaikan(Surat $surat, User $petugas): void
    {
        $this->harus($surat, [Surat::DIAJUKAN, Surat::DIPROSES]);
        $this->pastikanKepalaDesa();
        if ($surat->jenis->perlu_ttd) {
            $surat->update(['status' => Surat::MENUNGGU_TTD, 'petugas_id' => $surat->petugas_id ?? $petugas->id]);
            $kepala = $this->pemegang('desa.surat.ttd');
            if ($kepala->isNotEmpty()) {
                rescue(fn () => Notification::send($kepala, new SuratMenungguTtd($surat)));
            }

            return;
        }
        $surat->petugas_id ??= $petugas->id;
        $this->terbitkan($surat);
    }

    /** Village head approves: number, PDF, done. */
    public function setujui(Surat $surat): void
    {
        $this->harus($surat, [Surat::MENUNGGU_TTD]);
        $this->pastikanKepalaDesa();
        $this->terbitkan($surat);
    }

    public function tolak(Surat $surat, User $petugas, string $alasan): void
    {
        $this->harus($surat, [Surat::DIAJUKAN, Surat::DIPROSES, Surat::MENUNGGU_TTD]);
        $surat->update(['status' => Surat::DITOLAK, 'alasan_tolak' => $alasan, 'petugas_id' => $surat->petugas_id ?? $petugas->id]);
        $this->kabariWarga($surat);
    }

    /** Re-render the PDF of a finished letter (after fixing the template or the signature image). */
    public function buatUlangPdf(Surat $surat): void
    {
        $this->harus($surat, [Surat::SELESAI]);
        $surat->update(['berkas' => $this->pdf->buat($surat)]);
    }

    private function terbitkan(Surat $surat): Surat
    {
        $kepala = $this->pastikanKepalaDesa();
        $tanggal = now(Situs::zona())->startOfDay();
        DB::transaction(function () use ($surat, $kepala, $tanggal) {
            $n = $this->nomor->berikut($surat, $tanggal);
            $surat->fill([
                'nomor' => $n['nomor'], 'urut' => $n['urut'], 'tahun' => $n['tahun'], 'tanggal_surat' => $tanggal->toDateString(),
                'penandatangan' => ['nama' => $kepala->nama, 'jabatan' => $kepala->jabatan, 'nip' => $kepala->nip, 'tanda_tangan' => $kepala->tanda_tangan],
                'status' => Surat::SELESAI, 'selesai_at' => now(),
            ])->save();
        });
        $surat->update(['berkas' => $this->pdf->buat($surat)]);
        $this->kabariWarga($surat);

        return $surat;
    }

    private function kabariWarga(Surat $surat): void
    {
        if ($surat->email !== null && $surat->sumber === 'online') {
            rescue(fn () => Notification::route('mail', $surat->email)->notify(new SuratWarga($surat)));
        }
    }

    /** @param  list<string>  $boleh */
    private function harus(Surat $surat, array $boleh): void
    {
        if (! in_array($surat->status, $boleh, true)) {
            throw new DomainException(__('desa::desa.surat.status_tidak_sesuai', ['status' => $surat->statusLabel()]));
        }
    }

    private function pastikanKepalaDesa(): Perangkat
    {
        return Perangkat::kepalaDesa() ?? throw new DomainException(__('desa::desa.surat.belum_ada_kepala_desa'));
    }

    /**
     * Only the declared fields, trimmed.
     *
     * @param  array<string, mixed>  $isian
     * @return array<string, string>
     */
    private function bersihkan(JenisSurat $jenis, array $isian): array
    {
        $out = [];
        foreach ($jenis->daftarIsian() as $d) {
            $v = $isian[$d['kunci']] ?? null;
            $out[$d['kunci']] = is_scalar($v) ? mb_substr(trim((string) $v), 0, 2000) : '';
        }

        return $out;
    }

    /** @return Collection<int, User> */
    private function pemegang(string $izin): Collection
    {
        return User::query()->whereHas('roles')->get()->filter(fn (User $u) => $u->can($izin))->values();
    }
}
