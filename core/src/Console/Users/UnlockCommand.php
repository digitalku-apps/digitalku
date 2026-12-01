<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Users;

use Digitalku\Core\Auth\LoginThrottle;
use Illuminate\Console\Command;

class UnlockCommand extends Command
{
    protected $signature = 'dk:user:unlock {username}';

    protected $description = 'Clear the failed-login lockout of a username';

    public function handle(LoginThrottle $throttle): int
    {
        $username = (string) $this->argument('username');
        $throttle->unlock($username);
        $throttle->unlock($username.'|2fa');
        $this->components->info(__('dk::auth.cli.unlocked', ['username' => $username]));

        return self::SUCCESS;
    }
}
