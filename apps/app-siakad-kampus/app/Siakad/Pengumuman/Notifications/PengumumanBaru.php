<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To the audience of a newly published announcement. */
class PengumumanBaru extends DkNotification
{
    public function __construct(public readonly int $pengumumanId, public readonly string $judul) {}

    public function type(): string
    {
        return 'siakad.pengumuman';
    }

    public function title(): string
    {
        return __('siakad::siakad.pengumuman.notify_title');
    }

    public function lines(): array
    {
        return [$this->judul];
    }

    public function url(): ?string
    {
        return route('dk.siakad.admin.pengumuman.baca').'#p-'.$this->pengumumanId;
    }

    public function icon(): string
    {
        return 'megaphone';
    }
}
