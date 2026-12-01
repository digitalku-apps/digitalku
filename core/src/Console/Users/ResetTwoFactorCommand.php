<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Users;

use Illuminate\Console\Command;

class ResetTwoFactorCommand extends Command
{
    use ResolvesUser;

    protected $signature = 'dk:2fa:reset {username}';

    protected $description = 'Turn off two-factor authentication for a user (emergency)';

    public function handle(): int
    {
        $user = $this->resolveUser();
        if ($user === null || ! method_exists($user, 'resetTwoFactor')) {
            return self::FAILURE;
        }

        $user->resetTwoFactor();
        $this->components->info(__('dk::auth.cli.2fa_reset', ['username' => $user->getAttribute('username')]));

        return self::SUCCESS;
    }
}
