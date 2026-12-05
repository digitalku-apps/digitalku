<?php

declare(strict_types=1);

namespace App\Shop\Pesanan;

/**
 * One global tax rate (spec 30 §1, Settings → Toko → Pajak). Prices either
 * already include the tax (the tax is shown, the total stays) or exclude it
 * (the tax is added on top).
 */
final class Pajak
{
    public static function aktif(): bool
    {
        return (bool) setting('toko.pajak.aktif', false) && self::tarif() > 0;
    }

    public static function tarif(): float
    {
        return max(0.0, min(100.0, (float) setting('toko.pajak.tarif', 11)));
    }

    /** Catalog prices already include the tax. */
    public static function termasuk(): bool
    {
        return (bool) setting('toko.pajak.termasuk', true);
    }

    public static function kenaOngkir(): bool
    {
        return (bool) setting('toko.pajak.ongkir', false);
    }

    public static function nama(): string
    {
        $nama = trim((string) setting('toko.pajak.nama', 'PPN'));

        return $nama !== '' ? $nama : 'PPN';
    }

    public static function format(float $tarif): string
    {
        return rtrim(rtrim(number_format($tarif, 2, ',', '.'), '0'), ',').'%';
    }

    /** Tax on $dasar (whole rupiah, rounded half up). */
    public static function hitung(int $dasar, float $tarif, bool $termasuk): int
    {
        if ($dasar <= 0 || $tarif <= 0) {
            return 0;
        }

        return (int) round($termasuk ? $dasar * $tarif / (100 + $tarif) : $dasar * $tarif / 100);
    }
}
