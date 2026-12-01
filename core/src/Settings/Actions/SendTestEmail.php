<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings\Actions;

use Digitalku\Core\Notifications\MailTester;
use Digitalku\Core\Settings\CardAction;
use RuntimeException;

/** Settings → Email → SMTP: send a test email to the signed-in user. */
final class SendTestEmail implements CardAction
{
    public function __invoke(array $values): string
    {
        $email = (string) auth()->user()?->getAttribute('email');
        if ($email === '') {
            throw new RuntimeException(__('dk::settings.page.no_email'));
        }

        $error = MailTester::send($email);
        if ($error !== null) {
            throw new RuntimeException(__('dk::notifications.test_mail.failed', ['error' => $error]));
        }

        return __('dk::notifications.test_mail.sent', ['email' => $email]);
    }
}
