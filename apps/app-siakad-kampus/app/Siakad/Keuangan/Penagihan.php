<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Audit\Audit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Creating bills (spec 20 §10): rate lookup (program + intake year + UKT group,
 * most specific wins), discount / scholarship, bulk per term with a preview,
 * manual per student, cancel.
 */
class Penagihan
{
    public function __construct(private Akses $akses) {}

    public function tarif(Mahasiswa $mahasiswa, string $jenis): ?Tarif
    {
        return Tarif::withoutDataScope()->where('aktif', true)->where('jenis', $jenis)->where('prodi_id', $mahasiswa->prodi_id)
            ->where(fn ($q) => $q->whereNull('angkatan')->orWhere('angkatan', $mahasiswa->angkatan))
            ->where(fn ($q) => $q->whereNull('kelompok_ukt')->orWhere('kelompok_ukt', $mahasiswa->kelompok_ukt))
            ->get()
            ->sortByDesc(fn (Tarif $t) => ($t->angkatan !== null ? 2 : 0) + ($t->kelompok_ukt !== null ? 1 : 0))
            ->first();
    }

    /** Discount / scholarship of the student on an amount (never more than the amount). */
    public function potongan(Mahasiswa $mahasiswa, float $subtotal): float
    {
        $nilai = (float) $mahasiswa->potongan_nilai;
        $potongan = match ($mahasiswa->potongan_jenis) {
            'persen' => $subtotal * min(100, $nilai) / 100,
            'nominal' => $nilai,
            default => 0.0,
        };

        return round(min($subtotal, max(0.0, $potongan)), 2);
    }

    /**
     * Who would be billed: active students in the user's scope (optionally one program).
     *
     * @return Collection<int, array{mahasiswa: Mahasiswa, tarif: Tarif|null, subtotal: float, potongan: float, total: float, sudah: bool}>
     */
    public function pratinjau(Semester $semester, string $jenis, ?Model $user, ?int $prodiId = null): Collection
    {
        $existing = Tagihan::withoutDataScope()->where('semester_id', $semester->id)->where('jenis', $jenis)
            ->where('status', '!=', Tagihan::BATAL)->pluck('mahasiswa_id')->flip();

        return Mahasiswa::withoutDataScope()->where('status', 'aktif')
            ->when($prodiId !== null, fn ($q) => $q->where('prodi_id', $prodiId))
            ->orderBy('nim')->get()
            ->filter(fn (Mahasiswa $m) => $this->akses->canBill($user, $m))
            ->map(function (Mahasiswa $m) use ($jenis, $existing) {
                $tarif = $this->tarif($m, $jenis);
                $subtotal = (float) ($tarif->nominal ?? 0);
                $potongan = $this->potongan($m, $subtotal);

                return ['mahasiswa' => $m, 'tarif' => $tarif, 'subtotal' => $subtotal, 'potongan' => $potongan,
                    'total' => round($subtotal - $potongan, 2), 'sudah' => $existing->has($m->id)];
            })->values();
    }

    /**
     * Bills everyone in the preview who has a rate and no bill yet.
     *
     * @return int number of bills created
     */
    public function buatMassal(Semester $semester, string $jenis, ?Carbon $jatuhTempo, ?Model $user, ?int $prodiId = null): int
    {
        $rows = $this->pratinjau($semester, $jenis, $user, $prodiId)->filter(fn ($r) => ! $r['sudah'] && $r['tarif'] !== null && $r['total'] > 0);

        DB::transaction(function () use ($rows, $semester, $jenis, $jatuhTempo, $user) {
            foreach ($rows as $r) {
                /** @var Tarif $tarif */
                $tarif = $r['tarif'];
                $this->simpanTagihan($r['mahasiswa'], $semester, $jenis, [['nama' => $tarif->nama, 'nominal' => $r['subtotal']]], $r['potongan'], $jatuhTempo, null, $user);
            }
        });
        Audit::record('siakad.tagihan.bulk', log: 'siakad', subject: $semester, properties: ['jenis' => $jenis, 'jumlah' => $rows->count(), 'total' => $rows->sum('total')]);

        return $rows->count();
    }

    /**
     * A manual bill for one student.
     *
     * @param  list<array{nama: string, nominal: float|int|string}>  $items
     */
    public function buatManual(Mahasiswa $mahasiswa, ?Semester $semester, string $jenis, array $items, bool $pakaiPotongan, ?Carbon $jatuhTempo, ?string $keterangan, ?Model $user): Tagihan
    {
        if (! $this->akses->canBill($user, $mahasiswa)) {
            abort(403);
        }
        if (! in_array($jenis, Tarif::JENIS, true)) {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.jenis'));
        }
        $clean = [];
        foreach ($items as $item) {
            $nama = trim((string) $item['nama']);
            $nominal = is_numeric($item['nominal']) ? round((float) $item['nominal'], 2) : 0.0;
            if ($nama === '' || $nominal <= 0) {
                throw new KeuanganException(__('siakad::siakad.keuangan.err.item'));
            }
            $clean[] = ['nama' => mb_substr($nama, 0, 191), 'nominal' => $nominal];
        }
        if ($clean === []) {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.item'));
        }
        $subtotal = array_sum(array_column($clean, 'nominal'));

        return DB::transaction(fn () => $this->simpanTagihan($mahasiswa, $semester, $jenis, $clean,
            $pakaiPotongan ? $this->potongan($mahasiswa, $subtotal) : 0.0, $jatuhTempo, $keterangan, $user));
    }

    public function batal(Tagihan $tagihan, string $alasan, ?Model $user): void
    {
        if (! $this->akses->canManageTagihan($user, $tagihan)) {
            abort(403);
        }
        if (trim($alasan) === '') {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.reason_required'));
        }
        if ($tagihan->pembayaran()->whereIn('status', [Pembayaran::DITERIMA, Pembayaran::MENUNGGU])->exists()) {
            throw new KeuanganException(__('siakad::siakad.keuangan.err.has_payments'));
        }
        $tagihan->forceFill(['status' => Tagihan::BATAL, 'alasan_batal' => mb_substr(trim($alasan), 0, 191)])->save();
        Audit::record('siakad.tagihan.cancelled', log: 'siakad', subject: $tagihan, properties: ['nomor' => $tagihan->nomor, 'alasan' => $tagihan->alasan_batal]);
    }

    /** @param  list<array{nama: string, nominal: float}>  $items */
    private function simpanTagihan(Mahasiswa $m, ?Semester $semester, string $jenis, array $items, float $potongan, ?Carbon $jatuhTempo, ?string $keterangan, ?Model $user): Tagihan
    {
        $subtotal = round(array_sum(array_column($items, 'nominal')), 2);
        $tagihan = Tagihan::withoutDataScope()->create([
            'mahasiswa_id' => $m->id, 'prodi_id' => $m->prodi_id, 'user_id' => $m->user_id, 'semester_id' => $semester?->id,
            'jenis' => $jenis, 'keterangan' => $keterangan !== null && trim($keterangan) !== '' ? mb_substr(trim($keterangan), 0, 191) : null,
            'subtotal' => $subtotal, 'potongan' => $potongan, 'total' => round($subtotal - $potongan, 2),
            'jatuh_tempo' => $jatuhTempo, 'dibuat_oleh' => $user?->getKey(),
        ]);
        foreach ($items as $item) {
            $tagihan->items()->create($item);
        }
        if ($potongan > 0) {
            $tagihan->items()->create(['nama' => $m->potongan_keterangan ?: __('siakad::siakad.keuangan.discount'), 'nominal' => -$potongan]);
        }

        return $tagihan;
    }
}
