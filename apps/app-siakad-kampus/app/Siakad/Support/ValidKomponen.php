<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use App\Siakad\Nilai\Penilaian;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Default grade components: "Tugas=20" per line (optional "=presensi"), total 100. */
class ValidKomponen implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Penilaian::parseKomponen($value) === null) {
            $fail(__('siakad::siakad.settings.akademik.nilai.komponen_invalid'));
        }
    }
}
