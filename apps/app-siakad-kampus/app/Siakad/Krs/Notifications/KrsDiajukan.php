<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To the academic advisor: a student submitted a KRS. */
class KrsDiajukan extends DkNotification
{
    public function __construct(public readonly int $krsId, public readonly string $nama, public readonly string $nim, public readonly string $semester) {}

    public function type(): string
    {
        return 'siakad.krs.submitted';
    }

    public function title(): string
    {
        return __('siakad::siakad.krs.notify.submitted_title', ['nama' => $this->nama]);
    }

    public function lines(): array
    {
        return [__('siakad::siakad.krs.notify.submitted_body', ['nama' => $this->nama, 'nim' => $this->nim, 'semester' => $this->semester])];
    }

    public function url(): ?string
    {
        return route('dk.siakad.admin.perwalian');
    }

    public function icon(): string
    {
        return 'clipboard-check';
    }
}
