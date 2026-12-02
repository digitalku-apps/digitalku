<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Models\Dispensasi;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Contracts\KrsRequirement;
use App\Siakad\Orang\Models\Mahasiswa;

/**
 * KRS requirement "tuition paid" (spec 20 §7, §10; optional, Settings → Akademik → KRS):
 * every UKT/SPP bill of the term must be paid off, unless the student has a
 * dispensation for the term that is still valid. No bill = nothing owed.
 */
class KrsLunas implements KrsRequirement
{
    public static function aktif(): bool
    {
        return (bool) setting('akademik.krs.syarat_lunas', false);
    }

    public function failure(Mahasiswa $mahasiswa, Semester $semester): ?string
    {
        if (! self::aktif()) {
            return null;
        }
        $belum = Tagihan::withoutDataScope()->where('mahasiswa_id', $mahasiswa->id)->where('semester_id', $semester->id)
            ->where('jenis', 'ukt')->whereIn('status', [Tagihan::BELUM, Tagihan::SEBAGIAN])->get();
        if ($belum->isEmpty() || self::dispensasi($mahasiswa, $semester) !== null) {
            return null;
        }

        return __('siakad::siakad.keuangan.err.krs_unpaid', ['sisa' => Kasir::rupiah($belum->sum(fn (Tagihan $t) => $t->sisa()))]);
    }

    /** The student's dispensation for the term, when still valid. */
    public static function dispensasi(Mahasiswa $mahasiswa, Semester $semester): ?Dispensasi
    {
        $d = Dispensasi::withoutDataScope()->where('mahasiswa_id', $mahasiswa->id)->where('semester_id', $semester->id)->first();

        return $d !== null && $d->berlaku() ? $d : null;
    }
}
