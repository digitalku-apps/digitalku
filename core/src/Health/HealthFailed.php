<?php

declare(strict_types=1);

namespace Digitalku\Core\Health;

use Digitalku\Core\Notifications\DkNotification;

/** Daily check found failed items (sent to Super Admins). */
class HealthFailed extends DkNotification
{
    /** @param list<string> $checks labels of the failed checks */
    public function __construct(public readonly array $checks) {}

    public function type(): string
    {
        return 'core.system.health_failed';
    }

    public function title(): string
    {
        return __('dk::health.notification.title', ['count' => count($this->checks)]);
    }

    public function lines(): array
    {
        return [__('dk::health.notification.body'), implode(', ', $this->checks)];
    }

    public function url(): ?string
    {
        return route('dk.admin.health');
    }

    public function icon(): string
    {
        return 'heart-pulse';
    }

    public function level(): string
    {
        return 'danger';
    }
}
