<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers;

use Digitalku\Core\Auth\Impersonation;
use Illuminate\Http\RedirectResponse;

/** "Back to my account". Starting happens from the users table (with password confirmation). */
class ImpersonateController
{
    public function __invoke(): RedirectResponse
    {
        if (! Impersonation::stop()) {
            return redirect()->route('dk.admin.dashboard');
        }

        return redirect()->route('dk.admin.users.index')->with('dk.toast', ['message' => __('dk::impersonate.stopped'), 'type' => 'success']);
    }
}
