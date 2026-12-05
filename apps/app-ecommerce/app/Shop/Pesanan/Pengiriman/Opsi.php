<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Pengiriman;

/** One shipping choice shown at checkout. */
final class Opsi
{
    public function __construct(
        public readonly string $kode,
        public readonly string $label,
        public readonly int $biaya,
        public readonly bool $perluAlamat = true,
        public readonly ?string $kurir = null,
        public readonly ?string $layanan = null,
    ) {}
}
