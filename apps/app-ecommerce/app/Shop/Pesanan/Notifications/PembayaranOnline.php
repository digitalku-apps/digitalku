<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To order staff: an order was paid online (late = after it expired or was cancelled). */
class PembayaranOnline extends DkNotification
{
    public function __construct(public readonly int $orderId, public readonly string $nomor, public readonly string $jumlah, public readonly bool $terlambat = false) {}

    public function type(): string
    {
        return 'shop.pesanan.online';
    }

    public function title(): string
    {
        return __('shop::shop.pesanan.notify.online_title', ['nomor' => $this->nomor]);
    }

    public function lines(): array
    {
        return [__('shop::shop.pesanan.notify.'.($this->terlambat ? 'online_terlambat' : 'online_body'), ['jumlah' => $this->jumlah])];
    }

    public function url(): ?string
    {
        return route('dk.shop.admin.pesanan.show', $this->orderId);
    }

    public function icon(): string
    {
        return 'credit-card';
    }

    public function level(): string
    {
        return $this->terlambat ? 'danger' : 'success';
    }
}
