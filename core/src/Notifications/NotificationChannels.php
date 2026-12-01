<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Digitalku\Core\Auth\Mail;
use Digitalku\Core\Settings\Preferences;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Which channels a user receives a notification type on. */
class NotificationChannels
{
    private const string PREFIX = 'notify.';

    public function __construct(
        private readonly NotificationRegistry $registry,
        private readonly Preferences $preferences,
    ) {}

    /** @return list<string> channels the user chose (or the defaults) */
    public function chosen(Authenticatable $user, string $type): array
    {
        $definition = $this->registry->get($type);
        $defaults = $definition?->defaultChannels() ?? NotificationRegistry::CHANNELS;

        if ($definition === null || $definition->isMandatory()) {
            return $defaults;
        }

        $chosen = $this->preferences->raw($user, self::PREFIX.$type);

        return is_array($chosen) ? array_values(array_intersect(NotificationRegistry::CHANNELS, $chosen)) : $defaults;
    }

    /** @param  list<string>|null  $channels  null = back to the default */
    public function choose(Authenticatable $user, string $type, ?array $channels): void
    {
        $this->preferences->setRaw($user, self::PREFIX.$type, $channels === null ? null : array_values(array_intersect(NotificationRegistry::CHANNELS, $channels)));
    }

    /**
     * Channels actually used: email only when it can be delivered.
     *
     * @return list<string>
     */
    public function deliver(mixed $notifiable, string $type): array
    {
        if (! $notifiable instanceof Authenticatable) {
            return [NotificationRegistry::MAIL]; // on-demand (route('mail', ...))
        }

        $channels = $this->chosen($notifiable, $type);
        $hasEmail = $notifiable instanceof Model && filled($notifiable->getAttribute('email'));

        return array_values(array_filter($channels, fn (string $c) => $c !== NotificationRegistry::MAIL || ($hasEmail && Mail::isConfigured())));
    }
}
