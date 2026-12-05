<?php

declare(strict_types=1);

namespace App\Shop\Pesanan;

use App\Shop\Support\Rupiah;

/**
 * Money of one order: subtotal, shipping, discount, tax and total, computed in
 * one place for checkout, orders and (later) the cashier.
 */
final readonly class Rincian
{
    public function __construct(
        public int $subtotal,
        public int $ongkir,
        public int $diskon,
        public int $pajak,
        public ?float $pajakTarif,
        public bool $pajakTermasuk,
        public int $total,
    ) {}

    /** $diskonBarang reduces the goods, $diskonOngkir the shipping (free-shipping coupons). */
    public static function hitung(int $subtotal, int $ongkir, int $diskonBarang = 0, int $diskonOngkir = 0): self
    {
        $diskonBarang = max(0, min($diskonBarang, $subtotal));
        $diskonOngkir = max(0, min($diskonOngkir, $ongkir));
        $pajak = 0;
        $tarif = null;
        $termasuk = false;
        if (Pajak::aktif()) {
            $tarif = Pajak::tarif();
            $termasuk = Pajak::termasuk();
            $dasar = $subtotal - $diskonBarang + (Pajak::kenaOngkir() ? $ongkir - $diskonOngkir : 0);
            $pajak = Pajak::hitung($dasar, $tarif, $termasuk);
        }
        $diskon = $diskonBarang + $diskonOngkir;

        return new self($subtotal, $ongkir, $diskon, $pajak, $tarif, $termasuk, $subtotal + $ongkir - $diskon + ($termasuk ? 0 : $pajak));
    }

    public function pajakLabel(): ?string
    {
        if ($this->pajak <= 0 || $this->pajakTarif === null) {
            return null;
        }

        return __($this->pajakTermasuk ? 'shop::shop.pajak.label_termasuk' : 'shop::shop.pajak.label', ['nama' => Pajak::nama(), 'tarif' => Pajak::format($this->pajakTarif)]);
    }

    /** @return array{subtotal: string, ongkir: string, diskon: string|null, pajak: string|null, pajak_label: string|null, total: string} */
    public function label(): array
    {
        return [
            'subtotal' => Rupiah::format($this->subtotal),
            'ongkir' => Rupiah::format($this->ongkir),
            'diskon' => $this->diskon > 0 ? Rupiah::format($this->diskon) : null,
            'pajak' => $this->pajak > 0 ? Rupiah::format($this->pajak) : null,
            'pajak_label' => $this->pajakLabel(),
            'total' => Rupiah::format($this->total),
        ];
    }
}
