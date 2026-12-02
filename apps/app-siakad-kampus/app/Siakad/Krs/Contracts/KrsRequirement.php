<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Contracts;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Mahasiswa;

/**
 * Extra condition before a student may submit a KRS, e.g. "tuition paid or
 * dispensation" (spec 20 §7, §10 — added by the finance feature).
 *
 * Register in a service provider:
 *   $this->app->tag([UktLunas::class], KrsRequirement::TAG);
 */
interface KrsRequirement
{
    public const TAG = 'siakad.krs.requirements';

    /** Null when met; otherwise the message shown to the student. */
    public function failure(Mahasiswa $mahasiswa, Semester $semester): ?string;
}
