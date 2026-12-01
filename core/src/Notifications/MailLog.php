<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\Events\NotificationFailed;
use Symfony\Component\Mime\Address;
use Throwable;

/** Delivery log of the last 30 days (Settings → Email). */
class MailLog
{
    public const string TABLE = 'dk_mail_log';

    public const int KEEP_DAYS = 30;

    public function __construct(private readonly ConnectionResolverInterface $db) {}

    public function onSent(MessageSent $event): void
    {
        $message = $event->sent->getOriginalMessage();
        $to = method_exists($message, 'getTo') ? implode(', ', array_map(fn (Address $a) => $a->getAddress(), $message->getTo())) : '';
        $subject = method_exists($message, 'getSubject') ? (string) $message->getSubject() : null;
        $notification = $event->data['__laravel_notification'] ?? null;

        $this->write($to, $subject, 'sent', null, is_string($notification) ? $notification : null);
    }

    public function onFailed(NotificationFailed $event): void
    {
        if ($event->channel !== 'mail') {
            return;
        }
        $route = method_exists($event->notifiable, 'routeNotificationFor') ? $event->notifiable->routeNotificationFor('mail', $event->notification) : null;
        $to = is_array($route) ? implode(', ', array_map('strval', array_is_list($route) ? $route : array_keys($route))) : (string) $route;
        $exception = $event->data['exception'] ?? null;

        $this->write($to, null, 'failed', $exception instanceof Throwable ? $exception->getMessage() : null, $event->notification::class);
    }

    public function write(string $to, ?string $subject, string $status, ?string $error = null, ?string $notification = null): void
    {
        try {
            $this->db->connection()->table(self::TABLE)->insert([
                'to' => mb_substr($to, 0, 500),
                'subject' => $subject !== null ? mb_substr($subject, 0, 500) : null,
                'status' => $status,
                'error' => $error !== null ? mb_substr($error, 0, 5000) : null,
                'notification' => $notification,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // logging must never break sending
        }
    }

    public function prune(): int
    {
        return $this->db->connection()->table(self::TABLE)->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }
}
