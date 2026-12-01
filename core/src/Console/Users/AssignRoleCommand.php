<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Users;

use Digitalku\Core\Audit\Audit;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class AssignRoleCommand extends Command
{
    use ResolvesUser;

    protected $signature = 'dk:role:assign {username} {role}';

    protected $description = 'Give a role to a user';

    public function handle(): int
    {
        $user = $this->resolveUser();
        $role = Role::query()->where('name', $this->argument('role'))->first();

        if ($role === null) {
            $this->components->error(__('dk::access.cli.role_not_found', ['role' => $this->argument('role')]));

            return self::FAILURE;
        }

        if ($user === null || ! method_exists($user, 'assignRole')) {
            return self::FAILURE;
        }

        $user->assignRole($role);
        Audit::record('access.role_assigned', subject: $user, properties: ['role' => $role->name, 'via' => 'cli']);
        $this->components->info(__('dk::access.cli.role_assigned', ['role' => $role->name, 'username' => $user->getAttribute('username')]));

        return self::SUCCESS;
    }
}
