<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Localization\Locales;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin and auth pages: user preference → chosen on the login page → default. */
class SetAdminLocale
{
    public const string SESSION_KEY = 'dk.locale';

    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $request->user() !== null
            ? preference('language.default.locale')
            : ($request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null);

        Locales::apply(Locales::resolve($candidate));

        return $next($request);
    }
}
