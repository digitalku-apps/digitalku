<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Http\Controllers\Auth\ConfirmPasswordController;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `dk.password.confirm` middleware: the password must have been confirmed in
 * the last 15 minutes. After confirming, GET requests continue to the same
 * URL; other methods return to the page the form was submitted from.
 */
class RequirePassword
{
    public function handle(Request $request, Closure $next, ?int $timeout = null): Response
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        if (now()->getTimestamp() - $confirmedAt <= ($timeout ?? ConfirmPasswordController::TIMEOUT)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('dk::auth.confirm.required')], 423);
        }

        $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : url()->previous());

        return redirect()->route('dk.password.confirm');
    }
}
