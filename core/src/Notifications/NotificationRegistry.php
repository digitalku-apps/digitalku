<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

/**
 * Notification types (e.g. "siakad.krs.approved") with default channels.
 * Users pick channels per type in Profile → Notifications, except mandatory ones.
 */
class NotificationRegistry
{
    public const string DATABASE = 'database';

    public const string MAIL = 'mail';

    public const array CHANNELS = [self::DATABASE, self::MAIL];

    /** @var array<string, NotificationType> */
    private array $types = [];

    /** @param  string|array<string, string>  $label */
    public function type(string $key, string|array $label): NotificationType
    {
        return $this->types[$key] = new NotificationType($key, $label);
    }

    public function get(string $key): ?NotificationType
    {
        return $this->types[$key] ?? null;
    }

    /** @return array<string, NotificationType> */
    public function all(): array
    {
        return $this->types;
    }
}
