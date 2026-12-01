<?php

declare(strict_types=1);

namespace Digitalku\Core\UI;

final readonly class Banner
{
    /**
     * @param  'danger'|'warning'|'info'  $type
     */
    public function __construct(
        public string $message,
        public string $type = 'info',
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
        /** POST endpoint that hides the banner for the current session. */
        public ?string $dismissUrl = null,
        /** 'get' renders a link, 'post' a form button. */
        public string $actionMethod = 'get',
    ) {}
}
