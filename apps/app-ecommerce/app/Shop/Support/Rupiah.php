<?php

declare(strict_types=1);

namespace App\Shop\Support;

/** Money is stored as whole rupiah (integer); this formats it for display. */
final class Rupiah
{
    public static function format(int|float|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
