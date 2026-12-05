<?php

declare(strict_types=1);

namespace App\Shop\Support;

use Closure;

/**
 * Switch for the shop's own notifications (order status, staff notices, low stock).
 * Used while generating demo data so no e-mail goes to invented customers or to staff.
 */
final class Kabar
{
    private static int $senyap = 0;

    /**
     * Run $callback with shop notifications switched off.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function senyap(Closure $callback): mixed
    {
        self::$senyap++;
        try {
            return $callback();
        } finally {
            self::$senyap--;
        }
    }

    public static function aktif(): bool
    {
        return self::$senyap === 0;
    }
}
