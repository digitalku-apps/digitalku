<?php

declare(strict_types=1);

namespace App\Desa\Surat\Notifications;

use App\Desa\Surat\Models\Surat;
use Digitalku\Core\Notifications\DkNotification;

/** To the village head: a letter waits for approval/signature. */
class SuratMenungguTtd extends DkNotification
{
    public function __construct(public readonly Surat $surat) {}

    public function type(): string
    {
        return 'desa.surat.ttd';
    }

    public function title(): string
    {
        return __('desa::desa.surat.notify.ttd_title');
    }

    public function lines(): array
    {
        return [__('desa::desa.surat.notify.ttd_body', ['jenis' => $this->surat->jenis->nama, 'kode' => $this->surat->kode])];
    }

    public function url(): ?string
    {
        return route('dk.desa.admin.surat', ['f' => ['status' => 'menunggu_ttd']]);
    }

    public function icon(): string
    {
        return 'pen-line';
    }
}
