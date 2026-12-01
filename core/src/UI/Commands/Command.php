<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Commands;

/** One command palette result. Either a URL to open or a client action (JS event name). */
final readonly class Command
{
    public function __construct(
        public string $title,
        public string $group,
        public ?string $url = null,
        public ?string $icon = null,
        public ?string $subtitle = null,
        public ?string $event = null,
    ) {}

    /** @return array{title: string, group: string, url: ?string, icon: ?string, subtitle: ?string, event: ?string} */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
