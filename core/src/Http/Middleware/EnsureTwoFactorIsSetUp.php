<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Auth\Impersonation;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Users whose role requires 2FA must finish setup before anything else. */
class EnsureTwoFactorIsSetUp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! Impersonation::active()
            && method_exists($user, 'requiresTwoFactor') && $user->requiresTwoFactor()
            && method_exists($user, 'hasTwoFactorEnabled') && ! $user->hasTwoFactorEnabled()) {
            return $request->expectsJson()
                ? response()->json(['message' => __('dk::auth.two_factor.required')], 403)
                : redirect()->route('dk.2fa.setup');
        }

        return $next($request);
    }
}
