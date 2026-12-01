<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** "Send test email" with the current SMTP settings; failures are logged with the error. */
final class MailTester
{
    /** @return string|null error message, null when sent */
    public static function send(string $email): ?string
    {
        $subject = __('dk::notifications.test_mail.subject', ['app' => (string) setting('general.identity.name')]);

        // Settings may have changed in this request: rebuild the mailer.
        MailSettings::apply(app('config'));
        app('mail.manager')->forgetMailers();

        try {
            $html = (string) (new MailMessage)->subject($subject)
                ->line(__('dk::notifications.test_mail.body'))
                ->line(__('dk::notifications.test_mail.sent_at', ['time' => now()->toDateTimeString()]))
                ->render();
            Mail::html($html, fn ($message) => $message->to($email)->subject($subject));
        } catch (Throwable $e) {
            app(MailLog::class)->write($email, $subject, 'failed', $e->getMessage());

            return $e->getMessage();
        }

        return null;
    }
}
