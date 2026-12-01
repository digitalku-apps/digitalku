<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for notifications of a registered type. Channels follow the user's
 * choice; the in-app entry and the branded email are built from
 * title() / lines() / url(). Sent through the queue.
 */
abstract class DkNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** Registered type key, e.g. "core.security.new_device". */
    abstract public function type(): string;

    abstract public function title(): string;

    /** @return list<string> */
    public function lines(): array
    {
        return [];
    }

    public function url(): ?string
    {
        return null;
    }

    public function actionLabel(): ?string
    {
        return null;
    }

    /** Lucide icon name for the bell list. */
    public function icon(): string
    {
        return 'bell';
    }

    /** danger | warning | success | info | primary */
    public function level(): string
    {
        return 'primary';
    }

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return app(NotificationChannels::class)->deliver($notifiable, $this->type());
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title());
        foreach ($this->lines() as $line) {
            $mail->line($line);
        }
        if (($url = $this->url()) !== null) {
            $mail->action($this->actionLabel() ?? __('dk::notifications.open'), $url);
        }

        return $mail;
    }

    /** @return array<string, mixed> stored in the notifications table */
    public function toArray(mixed $notifiable): array
    {
        return [
            'type' => $this->type(),
            'title' => $this->title(),
            'body' => implode(' ', $this->lines()),
            'url' => $this->url(),
            'icon' => $this->icon(),
            'level' => $this->level(),
        ];
    }
}
