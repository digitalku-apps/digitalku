<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Pengiriman;

use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Data\Rate;
use Digitalku\Modules\Shipping\Shipping;

/** Shipping options from module-shipping (manual zone rates, pickup, Biteship couriers). */
final class OngkirModul implements PenyediaOngkir
{
    public function __construct(private readonly Shipping $shipping) {}

    public function opsi(?array $alamat, int $berat, int $subtotal): array
    {
        $rates = $this->shipping->rates(Address::fromArray($alamat ?? []), new Parcel($berat, $subtotal));

        return array_map(fn (Rate $r) => new Opsi($r->code(), $r->label(), $r->biaya, $r->perluAlamat, $r->kurir, $r->layanan), $rates);
    }

    /** Destination is needed before courier/zone rates can be shown. */
    public function perluAlamatDulu(): bool
    {
        return true;
    }
}
