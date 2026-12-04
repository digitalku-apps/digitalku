<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan;

use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use Digitalku\Core\Audit\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Payments (spec 20 §10): the student uploads a transfer proof → finance accepts
 * or rejects with a reason; finance may record cash directly. Instalments are
 * allowed (any amount up to the remaining balance). Accepted payments get a
 * receipt number and update the bill status.
 */
class Kasir
{
    public const DISK = 'local';

    public function __construct(private Akses $akses) {}

    public function unggah(Tagihan $tagihan, ?Model $user, mixed $jumlah, UploadedFile $bukti, ?Carbon $tanggal, ?string $catatan): Pembayaran
    {
        abort_unless($this->akses->canUpload($user, $tagihan), 403);
        $amount = $this->jumlah($tagihan, $jumlah, includePending: true);
        $path = $bukti->store('siakad/bukti/'.$tagihan->id, self::DISK);
        abort_if($path === false, 500);

        $p = Pembayaran::withoutDataScope()->create([
            'tagihan_id' => $tagihan->id, 'prodi_id' => $tagihan->prodi_id, 'user_id' => $tagihan->user_id,
            'jumlah' => $amount, 'metode' => Pembayaran::TRANSFER, 'tanggal' => $tanggal ?? today(),
            'bukti_path' => $path, 'catatan' => $this->teks($catatan), 'status' => Pembayaran::MENUNGGU, 'dicatat_oleh' => $user?->getKey(),
        ]);
        Audit::record('siakad.pembayaran.uploaded', log: 'siakad', subject: $p, properties: ['tagihan' => $tagihan->nomor, 'jumlah' => $amount]);

        return $p;
    }

    public function catatTunai(Tagihan $tagihan, ?Model $user, mixed $jumlah, ?Carbon $tanggal, ?string $catatan): Pembayaran
    {
        abort_unless($this->akses->canRecord($user, $tagihan), 403);
        $amount = $this->jumlah($tagihan, $jumlah, includePending: false);

        return DB::transaction(function () use ($tagihan, $user, $amount, $tanggal, $catatan) {
            $p = Pembayaran::withoutDataScope()->create([
                'tagihan_id' => $tagihan->id, 'prodi_id' => $tagihan->prodi_id, 'user_id' => $tagihan->user_id,
                'jumlah' => $amount, 'metode' => Pembayaran::TUNAI, 'tanggal' => $tanggal ?? today(), 'catatan' => $this->teks($catatan),
                'status' => Pembayaran::DITERIMA, 'dicatat_oleh' => $user?->getKey(), 'diverifikasi_oleh' => $user?->getKey(), 'diverifikasi_at' => now(),
            ]);
            $this->kuitansi($p);
            $tagihan->hitungUlang();
            Audit::record('siakad.pembayaran.cash', log: 'siakad', subject: $p, properties: ['tagihan' => $tagihan->nomor, 'jumlah' => $amount]);

            return $p;
        });
    }

    /**
     * Payment confirmed by the online gateway (module-payment): accepted at once, capped at what is still owed.
     * Returns null when the bill was already settled meanwhile (the gateway amount is then kept for refund by finance).
     */
    public function catatOnline(Tagihan $tagihan, int $amount, string $reference): ?Pembayaran
    {
        $tagihan->refresh();
        $jumlah = min((float) $amount, $tagihan->sisa());
        if (! $tagihan->terbuka() || $jumlah <= 0) {
            Audit::record('siakad.pembayaran.online_unapplied', log: 'siakad', subject: $tagihan, properties: ['reference' => $reference, 'jumlah' => $amount]);

            return null;
        }
        $p = Pembayaran::withoutDataScope()->create([
            'tagihan_id' => $tagihan->id, 'prodi_id' => $tagihan->prodi_id, 'user_id' => $tagihan->user_id,
            'jumlah' => $jumlah, 'metode' => Pembayaran::ONLINE, 'tanggal' => today(), 'catatan' => mb_substr($reference, 0, 191),
            'status' => Pembayaran::DITERIMA, 'diverifikasi_at' => now(),
        ]);
        $this->kuitansi($p);
        $tagihan->hitungUlang();
        Audit::record('siakad.pembayaran.online', log: 'siakad', subject: $p, properties: ['tagihan' => $tagihan->nomor, 'jumlah' => $jumlah, 'reference' => $reference]);

        return $p;
    }

    public function terima(Pembayaran $pembayaran, ?Model $user): void
    {
        abort_unless($this->akses->canVerify($user, $pembayaran), 403);
        $tagihan = $pembayaran->tagihan;
        abort_if($tagihan === null, 404);
        if (! $tagihan->terbuka() || (float) $pembayaran->jumlah > $tagihan->sisa() + 0.004) {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.exceeds', ['sisa' => self::rupiah($tagihan->sisa())]));
        }

        DB::transaction(function () use ($pembayaran, $tagihan, $user) {
            $pembayaran->forceFill(['status' => Pembayaran::DITERIMA, 'diverifikasi_oleh' => $user?->getKey(), 'diverifikasi_at' => now()])->save();
            $this->kuitansi($pembayaran);
            $tagihan->hitungUlang();
        });
        Audit::record('siakad.pembayaran.accepted', log: 'siakad', subject: $pembayaran, properties: ['tagihan' => $tagihan->nomor, 'jumlah' => (float) $pembayaran->jumlah]);
    }

    public function tolak(Pembayaran $pembayaran, ?Model $user, string $alasan): void
    {
        abort_unless($this->akses->canVerify($user, $pembayaran), 403);
        if (trim($alasan) === '') {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.reason_required'));
        }
        $pembayaran->forceFill(['status' => Pembayaran::DITOLAK, 'alasan_tolak' => mb_substr(trim($alasan), 0, 191),
            'diverifikasi_oleh' => $user?->getKey(), 'diverifikasi_at' => now()])->save();
        Audit::record('siakad.pembayaran.rejected', log: 'siakad', subject: $pembayaran, properties: ['alasan' => $pembayaran->alasan_tolak]);
    }

    public static function rupiah(float|int|string|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }

    /** Amount must be > 0 and not above what is still owed (minus proofs still waiting). */
    private function jumlah(Tagihan $tagihan, mixed $jumlah, bool $includePending): float
    {
        $amount = is_numeric($jumlah) ? round((float) $jumlah, 2) : 0.0;
        $sisa = $tagihan->sisa();
        if ($includePending) {
            $sisa = max(0.0, $sisa - (float) $tagihan->pembayaran()->where('status', Pembayaran::MENUNGGU)->sum('jumlah'));
        }
        if ($amount <= 0) {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.amount'));
        }
        if ($amount > $sisa + 0.004) {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.exceeds', ['sisa' => self::rupiah($sisa)]));
        }

        return $amount;
    }

    private function kuitansi(Pembayaran $p): void
    {
        if ($p->nomor === null) {
            $p->forceFill(['nomor' => sprintf('KW%s%06d', now()->format('Y'), $p->id)])->save();
        }
    }

    private function teks(?string $s): ?string
    {
        return $s !== null && trim($s) !== '' ? mb_substr(trim($s), 0, 191) : null;
    }
}
