<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Notifications;

use Digitalku\Core\Notifications\MailTester;
use Illuminate\Console\Command;

class TestMailCommand extends Command
{
    protected $signature = 'dk:mail:test {email}';

    protected $description = 'Send a test email with the current SMTP settings';

    public function handle(): int
    {
        $error = MailTester::send((string) $this->argument('email'));

        if ($error !== null) {
            $this->components->error(__('dk::notifications.test_mail.failed', ['error' => $error]));

            return self::FAILURE;
        }

        $this->components->info(__('dk::notifications.test_mail.sent', ['email' => $this->argument('email')]));

        return self::SUCCESS;
    }
}
