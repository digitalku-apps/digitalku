<?php

declare(strict_types=1);

namespace App\Shop\Keranjang;

use App\Shop\Katalog\Models\Variant;

/** One cart line with live catalog data. */
final class Baris
{
    public function __construct(public readonly Variant $variant, public readonly int $qty) {}

    public function subtotal(): int
    {
        return $this->variant->harga * $this->qty;
    }

    /** Null when the line can be ordered, else the reason. */
    public function masalah(): ?string
    {
        $p = $this->variant->product;
        if ($p->status !== 'terbit' || $p->trashed() || ! $this->variant->aktif) {
            return __('shop::shop.keranjang.tidak_tersedia');
        }
        if (! $this->variant->available($this->qty)) {
            return __('shop::shop.keranjang.stok_kurang', ['stok' => max(0, $this->variant->stok)]);
        }

        return null;
    }
}
