<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Localization\Locales;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Frontend: the default language has no URL prefix, others do (/en/...).
 * A prefix that is the default or not active gives 404. No browser-language redirect.
 */
class SetLocaleFromUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $prefix = $request->route('locale');

        if ($prefix !== null) {
            abort_unless(is_string($prefix) && Locales::isActive($prefix) && $prefix !== Locales::default(), 404);
            $request->route()?->forgetParameter('locale');
        }

        Locales::apply(is_string($prefix) ? $prefix : Locales::default());

        return $next($request);
    }
}
