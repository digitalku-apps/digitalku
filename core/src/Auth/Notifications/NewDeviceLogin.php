<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth\Notifications;

use Digitalku\Core\Notifications\DkNotification;

class NewDeviceLogin extends DkNotification
{
    public function __construct(
        public readonly string $device,
        public readonly string $ip,
        public readonly string $time,
    ) {}

    public function type(): string
    {
        return 'core.security.new_device';
    }

    public function title(): string
    {
        return __('dk::auth.new_device_mail.subject', ['app' => setting('general.identity.name')]);
    }

    public function lines(): array
    {
        return [
            __('dk::auth.new_device_mail.intro'),
            __('dk::auth.new_device_mail.details', ['device' => $this->device, 'ip' => $this->ip, 'time' => $this->time]),
            __('dk::auth.new_device_mail.not_you'),
        ];
    }

    public function url(): ?string
    {
        return route('dk.admin.profile.security');
    }

    public function actionLabel(): ?string
    {
        return __('dk::auth.new_device_mail.action');
    }

    public function icon(): string
    {
        return 'monitor-smartphone';
    }

    public function level(): string
    {
        return 'warning';
    }
}
