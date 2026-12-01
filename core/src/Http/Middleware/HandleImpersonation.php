<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Auth\Impersonation;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ends impersonation after 30 minutes and blocks sensitive pages meanwhile (spec 03 §4). */
class HandleImpersonation
{
    /** Route names (wildcards) unavailable while impersonating. */
    public const array BLOCKED = [
        'dk.admin.profile.security*',
        'dk.2fa.setup*',
        'dk.2fa.recovery-codes',
        'dk.admin.roles.*',
        'dk.password.confirm*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! Impersonation::active()) {
            return $next($request);
        }

        if (Impersonation::expired()) {
            Impersonation::stop(expired: true);
            session()->flash('dk.toast', ['message' => __('dk::impersonate.expired'), 'type' => 'warning']);

            return $request->expectsJson() || $request->is('livewire*')
                ? response()->json(['message' => __('dk::impersonate.expired')], 409)
                : redirect()->route('dk.admin.users.index');
        }

        if ($request->routeIs(...self::BLOCKED)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('dk::impersonate.blocked')], 403);
            }
            session()->flash('dk.toast', ['message' => __('dk::impersonate.blocked'), 'type' => 'warning']);

            return redirect()->route('dk.admin.dashboard');
        }

        return $next($request);
    }
}
