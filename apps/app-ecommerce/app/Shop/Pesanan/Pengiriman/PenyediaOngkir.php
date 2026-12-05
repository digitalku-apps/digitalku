<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Pengiriman;

/**
 * Source of shipping options at checkout. The app binds a simple settings-based
 * provider; module-shipping (spec 30 §9) replaces the binding.
 */
interface PenyediaOngkir
{
    /**
     * @param  array<string, string|null>|null  $alamat  destination (null before the buyer fills it)
     * @param  int  $berat  grams
     * @return list<Opsi>
     */
    public function opsi(?array $alamat, int $berat, int $subtotal): array;

    /** Options depend on the destination (checkout asks for the address first). */
    public function perluAlamatDulu(): bool;
}
