<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use App\Siakad\Akademik\Skala;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Grade scale text: "A=85=4.00" per line, unique letters, lowest minimum 0. */
class ValidSkala implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && trim($value) !== '' && Skala::parse($value) === null) {
            $fail(__('siakad::siakad.settings.akademik.nilai.skala_invalid'));
        }
    }
}
