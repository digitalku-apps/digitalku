<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** The value is a regular expression body (without delimiters) that compiles. */
class ValidPattern implements ValidationRule
{
    public static function compile(string $pattern): string
    {
        return '/^(?:'.str_replace('/', '\/', $pattern).')$/';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && $value !== '' && @preg_match(self::compile($value), '') === false) {
            $fail(__('siakad::siakad.settings.akademik.mahasiswa.nim_pattern_invalid'));
        }
    }
}
