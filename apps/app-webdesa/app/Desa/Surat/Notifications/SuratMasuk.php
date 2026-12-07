<?php

declare(strict_types=1);

namespace App\Desa\Surat\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To service staff: a summary that online letter requests are waiting (at most hourly). */
class SuratMasuk extends DkNotification
{
    public function __construct(public readonly int $jumlah) {}

    public function type(): string
    {
        return 'desa.surat.masuk';
    }

    public function title(): string
    {
        return __('desa::desa.surat.notify.masuk_title');
    }

    public function lines(): array
    {
        return [trans_choice('desa::desa.surat.notify.masuk_body', $this->jumlah, ['n' => $this->jumlah])];
    }

    public function url(): ?string
    {
        return route('dk.desa.admin.surat', ['f' => ['status' => 'diajukan']]);
    }

    public function icon(): string
    {
        return 'file-text';
    }

    public function level(): string
    {
        return 'warning';
    }
}
