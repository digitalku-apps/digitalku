<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To order staff: a buyer uploaded a transfer receipt to check. */
class BuktiTransferMasuk extends DkNotification
{
    public function __construct(public readonly int $orderId, public readonly string $nomor, public readonly string $jumlah) {}

    public function type(): string
    {
        return 'shop.pesanan.bukti';
    }

    public function title(): string
    {
        return __('shop::shop.pesanan.notify.bukti_title', ['nomor' => $this->nomor]);
    }

    public function lines(): array
    {
        return [__('shop::shop.pesanan.notify.bukti_body', ['jumlah' => $this->jumlah])];
    }

    public function url(): ?string
    {
        return route('dk.shop.admin.pesanan.show', $this->orderId);
    }

    public function icon(): string
    {
        return 'receipt';
    }

    public function level(): string
    {
        return 'warning';
    }
}
