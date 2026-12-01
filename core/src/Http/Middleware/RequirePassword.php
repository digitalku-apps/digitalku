<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Http\Controllers\Auth\ConfirmPasswordController;
use Illuminate\Auth\Middleware\RequirePassword as BaseRequirePassword;
use Symfony\Component\HttpFoundation\Response;

/** `dk.password.confirm` middleware: 15-minute password confirmation. */
class RequirePassword extends BaseRequirePassword
{
    public function handle($request, Closure $next, $redirectToRoute = null, $passwordTimeoutSeconds = null): Response
    {
        return parent::handle($request, $next, $redirectToRoute ?? 'dk.password.confirm', $passwordTimeoutSeconds ?? ConfirmPasswordController::TIMEOUT);
    }
}
