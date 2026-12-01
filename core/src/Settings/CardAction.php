<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

/**
 * Button on a settings card (Card::action()). Receives the card's saved
 * values (short field names) and returns the message shown in a toast.
 * Throw an exception to show an error instead.
 */
interface CardAction
{
    /** @param  array<string, mixed>  $values */
    public function __invoke(array $values): string;
}
