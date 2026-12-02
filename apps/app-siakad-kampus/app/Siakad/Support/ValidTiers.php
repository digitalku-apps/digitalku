<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use App\Siakad\Krs\KrsService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** "IPS=maks SKS" per line, e.g. "3.00=24". */
class ValidTiers implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || KrsService::parseTiers($value) === null) {
            $fail(__('siakad::siakad.settings.akademik.krs.batas_sks_invalid'));
        }
    }
}
