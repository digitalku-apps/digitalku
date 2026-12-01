<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Users;

use Digitalku\Core\Auth\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;

class SetPasswordCommand extends Command
{
    use ResolvesUser;

    protected $signature = 'dk:user:password {username} {--password= : New password (prompted when omitted)}';

    protected $description = 'Set a new password for a user';

    public function handle(): int
    {
        $user = $this->resolveUser();
        if ($user === null) {
            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?? password(label: __('dk::auth.cli.new_password'), required: true));

        $validator = Validator::make(['password' => $password], ['password' => [PasswordRules::make()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $user->forceFill(['password' => Hash::make($password), 'remember_token' => null])->save();
        $this->components->info(__('dk::auth.cli.password_set', ['username' => $user->getAttribute('username')]));

        return self::SUCCESS;
    }
}
