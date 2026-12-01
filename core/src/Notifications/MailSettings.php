<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Illuminate\Contracts\Config\Repository;
use Throwable;

/** Settings → Email (SMTP, sender) applied to Laravel's mail config before the mailer is built. */
final class MailSettings
{
    public static function apply(Repository $config): void
    {
        try {
            $host = setting('email.smtp.host');
            $fromAddress = setting('email.sender.from_address');
            $fromName = setting('email.sender.from_name') ?: setting('general.identity.name');
            $replyTo = setting('email.sender.reply_to');
            $encryption = (string) setting('email.smtp.encryption', 'tls');
            $smtp = [
                'port' => (int) setting('email.smtp.port', 587),
                'username' => setting('email.smtp.username'),
                'password' => setting('email.smtp.password'),
            ];
        } catch (Throwable) {
            return; // not installed yet
        }

        if (filled($host)) {
            $config->set('mail.default', 'smtp');
            $config->set('mail.mailers.smtp', array_merge((array) $config->get('mail.mailers.smtp', []), $smtp, [
                'transport' => 'smtp',
                'host' => $host,
                'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'auto_tls' => $encryption !== 'none',
                'url' => null,
            ]));
        }

        if (filled($fromAddress)) {
            $config->set('mail.from.address', $fromAddress);
        }
        if (filled($fromName)) {
            $config->set('mail.from.name', $fromName);
        }
        if (filled($replyTo)) {
            $config->set('mail.reply_to', ['address' => $replyTo, 'name' => $fromName]);
        }
    }
}
