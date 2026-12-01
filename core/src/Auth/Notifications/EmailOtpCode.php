<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

class EmailOtpCode extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly int $minutes,
    ) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('dk::auth.otp_mail.subject', ['app' => setting('general.identity.name')]))
            ->line(__('dk::auth.otp_mail.intro'))
            ->line('**'.$this->code.'**')
            ->line(__('dk::auth.otp_mail.expires', ['minutes' => $this->minutes]))
            ->line(__('dk::auth.otp_mail.ignore'));
    }

    /** Sent immediately (not queued): the user is waiting on the login screen. */
    public function sendTo(string $email): void
    {
        Notifier::route('mail', $email)->notifyNow($this);
    }
}
