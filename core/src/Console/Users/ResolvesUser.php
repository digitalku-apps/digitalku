<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Users;

use Digitalku\Core\Auth\Users;
use Illuminate\Database\Eloquent\Model;

trait ResolvesUser
{
    private function resolveUser(): ?Model
    {
        $user = Users::findByUsername((string) $this->argument('username'));

        if ($user === null) {
            $this->components->error(__('dk::auth.cli.not_found', ['username' => $this->argument('username')]));
        }

        return $user;
    }
}
