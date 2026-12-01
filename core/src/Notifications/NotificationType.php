<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Digitalku\Core\Support\Label;

/** A kind of notification registered by core, a module or the app. */
class NotificationType
{
    /** @var list<string> */
    private array $channels = [NotificationRegistry::DATABASE, NotificationRegistry::MAIL];

    private bool $mandatory = false;

    /** @var string|array<string, string>|null */
    private string|array|null $description = null;

    private string $group = 'general';

    /** @param  string|array<string, string>  $label */
    public function __construct(
        public readonly string $key,
        private readonly string|array $label,
    ) {}

    /** @param  list<string>  $channels  default channels: database (in-app) and/or mail */
    public function channels(array $channels): self
    {
        $this->channels = array_values(array_intersect($channels, NotificationRegistry::CHANNELS));

        return $this;
    }

    /** Users cannot turn it off (e.g. account security). */
    public function mandatory(bool $mandatory = true): self
    {
        $this->mandatory = $mandatory;

        return $this;
    }

    /** @param  string|array<string, string>  $description */
    public function description(string|array $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function group(string $group): self
    {
        $this->group = $group;

        return $this;
    }

    public function getLabel(): string
    {
        return Label::from($this->label)->resolve();
    }

    public function getDescription(): ?string
    {
        return $this->description !== null ? Label::from($this->description)->resolve() : null;
    }

    /** @return list<string> */
    public function defaultChannels(): array
    {
        return $this->channels;
    }

    public function isMandatory(): bool
    {
        return $this->mandatory;
    }

    public function getGroup(): string
    {
        return $this->group;
    }
}
