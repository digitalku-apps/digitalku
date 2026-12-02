<?php

declare(strict_types=1);

namespace App\Siakad\Akademik;

/** Default grade scale (spec 20 §9). Per-program scales arrive with the grades feature. */
final class Skala
{
    /** @var array<string, float> letter → weight */
    public const BOBOT = ['A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7, 'C+' => 2.3, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];

    public static function bobot(string $huruf): float
    {
        return self::BOBOT[strtoupper(trim($huruf))] ?? 0.0;
    }
}
