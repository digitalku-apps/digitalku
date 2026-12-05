<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Pengiriman;

/** Flat rate (free above an amount) and pickup, from Settings → Toko → Pengiriman. */
final class OngkirSederhana implements PenyediaOngkir
{
    public function opsi(?array $alamat, int $berat, int $subtotal): array
    {
        $opsi = [];
        if ((bool) setting('toko.pengiriman.kirim', true)) {
            $gratisDiAtas = (int) setting('toko.pengiriman.gratis_di_atas', 0);
            $biaya = $gratisDiAtas > 0 && $subtotal >= $gratisDiAtas ? 0 : (int) setting('toko.pengiriman.tarif_flat', 15000);
            $opsi[] = new Opsi('flat', __('shop::shop.checkout.kirim_flat'), $biaya);
        }
        if ((bool) setting('toko.pengiriman.ambil_di_toko', false)) {
            $opsi[] = new Opsi('ambil', __('shop::shop.checkout.ambil_di_toko'), 0, false);
        }

        return $opsi;
    }

    public function perluAlamatDulu(): bool
    {
        return false;
    }
}
