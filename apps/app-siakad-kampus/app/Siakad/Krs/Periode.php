<?php

declare(strict_types=1);

namespace App\Siakad\Krs;

use App\Siakad\Akademik\Models\Semester;
use Illuminate\Support\Carbon;

/** KRS windows of a term (Master → Semester). Outside them only BAAK may change a KRS. */
class Periode
{
    public static function krs(Semester $semester): bool
    {
        return self::within($semester->krs_mulai, $semester->krs_selesai);
    }

    /** Batal-tambah: an approved KRS may be reopened. */
    public static function revisi(Semester $semester): bool
    {
        return self::within($semester->revisi_mulai, $semester->revisi_selesai);
    }

    public static function open(Semester $semester): bool
    {
        return self::krs($semester) || self::revisi($semester);
    }

    private static function within(?Carbon $from, ?Carbon $until): bool
    {
        $today = now()->startOfDay();

        return $from !== null && $until !== null && $today->betweenIncluded($from->copy()->startOfDay(), $until->copy()->startOfDay());
    }
}
