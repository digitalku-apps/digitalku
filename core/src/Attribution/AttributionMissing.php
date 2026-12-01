<?php

declare(strict_types=1);

namespace Digitalku\Core\Attribution;

use Digitalku\Core\Notifications\DkNotification;
use Illuminate\Support\Carbon;

class AttributionMissing extends DkNotification
{
    public function __construct(public readonly string $area, public readonly string $page, public readonly Carbon $deadline) {}

    public function type(): string
    {
        return 'core.system.attribution';
    }

    public function title(): string
    {
        return __('dk::attribution.notification.title');
    }

    public function lines(): array
    {
        return [
            __('dk::attribution.notification.body', ['page' => $this->page]),
            __('dk::attribution.notification.deadline', ['time' => $this->deadline->translatedFormat('j F Y, H:i')]),
        ];
    }

    public function url(): ?string
    {
        return route('dk.admin.health');
    }

    public function icon(): string
    {
        return 'scale';
    }

    public function level(): string
    {
        return 'danger';
    }
}
