<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

/** Whether outgoing email can actually reach users. */
final class Mail
{
    public static function isConfigured(): bool
    {
        if (filled(setting('email.smtp.host'))) {
            return true;
        }

        return ! in_array(config('mail.default'), [null, 'log', 'array'], true);
    }
}
