<?php

declare(strict_types=1);

namespace App\Shop\Stok\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To stock staff: a variant just dropped to the low-stock level (or ran out). */
class StokMenipis extends DkNotification
{
    public function __construct(public readonly string $nama, public readonly string $sku, public readonly int $stok) {}

    public function type(): string
    {
        return 'shop.stok.menipis';
    }

    public function title(): string
    {
        return __($this->stok <= 0 ? 'shop::shop.stok.notify.habis_title' : 'shop::shop.stok.notify.menipis_title', ['nama' => $this->nama]);
    }

    public function lines(): array
    {
        return [__('shop::shop.stok.notify.body', ['sku' => $this->sku, 'stok' => $this->stok])];
    }

    public function url(): ?string
    {
        return route('dk.shop.admin.stok');
    }

    public function icon(): string
    {
        return 'package';
    }

    public function level(): string
    {
        return $this->stok <= 0 ? 'danger' : 'warning';
    }
}
