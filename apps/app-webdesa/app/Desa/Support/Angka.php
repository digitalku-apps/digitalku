<?php

declare(strict_types=1);

namespace App\Desa\Support;

/** Number labels that follow the interface language. */
final class Angka
{
    /** 78.9 → "78,9%" (or "78.9%" in English); null → "–". */
    public static function persen(?float $persen): string
    {
        if ($persen === null) {
            return '–';
        }
        $en = str_starts_with(app()->getLocale(), 'en');

        return number_format($persen, 1, $en ? '.' : ',', $en ? ',' : '.').'%';
    }
}
