<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To the student: the advisor approved or returned the KRS. */
class KrsDiputuskan extends DkNotification
{
    public function __construct(public readonly int $krsId, public readonly bool $approved, public readonly string $semester, public readonly ?string $catatan) {}

    public function type(): string
    {
        return 'siakad.krs.decided';
    }

    public function title(): string
    {
        return __($this->approved ? 'siakad::siakad.krs.notify.approved_title' : 'siakad::siakad.krs.notify.returned_title', ['semester' => $this->semester]);
    }

    public function lines(): array
    {
        return array_values(array_filter([
            __($this->approved ? 'siakad::siakad.krs.notify.approved_body' : 'siakad::siakad.krs.notify.returned_body', ['semester' => $this->semester]),
            $this->catatan !== null ? __('siakad::siakad.krs.notify.note', ['catatan' => $this->catatan]) : null,
        ]));
    }

    public function url(): ?string
    {
        return route('dk.siakad.admin.krs.saya');
    }

    public function icon(): string
    {
        return $this->approved ? 'circle-check' : 'undo-2';
    }

    public function level(): string
    {
        return $this->approved ? 'success' : 'warning';
    }
}
