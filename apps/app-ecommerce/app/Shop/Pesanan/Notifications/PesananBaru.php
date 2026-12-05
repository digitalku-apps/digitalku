<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To order staff: a new order came in. */
class PesananBaru extends DkNotification
{
    public function __construct(public readonly int $orderId, public readonly string $nomor, public readonly string $nama, public readonly string $total) {}

    public function type(): string
    {
        return 'shop.pesanan.baru';
    }

    public function title(): string
    {
        return __('shop::shop.pesanan.notify.baru_title', ['nomor' => $this->nomor]);
    }

    public function lines(): array
    {
        return [__('shop::shop.pesanan.notify.baru_body', ['nama' => $this->nama, 'total' => $this->total])];
    }

    public function url(): ?string
    {
        return route('dk.shop.admin.pesanan.show', $this->orderId);
    }

    public function icon(): string
    {
        return 'shopping-bag';
    }

    public function level(): string
    {
        return 'info';
    }
}
