<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

class NewDeviceLogin extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $device,
        public readonly string $ip,
        public readonly string $time,
    ) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('dk::auth.new_device_mail.subject', ['app' => setting('general.identity.name')]))
            ->line(__('dk::auth.new_device_mail.intro'))
            ->line(__('dk::auth.new_device_mail.details', ['device' => $this->device, 'ip' => $this->ip, 'time' => $this->time]))
            ->line(__('dk::auth.new_device_mail.not_you'))
            ->action(__('dk::auth.new_device_mail.action'), route('dk.admin.profile.security'));
    }

    public function sendTo(string $email): void
    {
        Notifier::route('mail', $email)->notify($this);
    }
}
