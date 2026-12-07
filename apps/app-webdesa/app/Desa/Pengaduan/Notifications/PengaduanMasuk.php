<?php

declare(strict_types=1);

namespace App\Desa\Pengaduan\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To service staff: a summary that new complaints are waiting (at most hourly). */
class PengaduanMasuk extends DkNotification
{
    public function __construct(public readonly int $jumlah) {}

    public function type(): string
    {
        return 'desa.pengaduan.masuk';
    }

    public function title(): string
    {
        return __('desa::desa.pengaduan.notify.masuk_title');
    }

    public function lines(): array
    {
        return [trans_choice('desa::desa.pengaduan.notify.masuk_body', $this->jumlah, ['n' => $this->jumlah])];
    }

    public function url(): ?string
    {
        return route('dk.desa.admin.pengaduan', ['f' => ['status' => 'baru']]);
    }

    public function icon(): string
    {
        return 'message-square-warning';
    }

    public function level(): string
    {
        return 'warning';
    }
}
