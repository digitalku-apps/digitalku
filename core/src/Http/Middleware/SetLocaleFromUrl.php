<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Localization\Locales;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Frontend: the default language has no URL prefix, others do (/en/...).
 * The default language's prefix redirects (301) to the address without it, so
 * old or guessed links keep working without duplicate pages; a prefix that is
 * not an active language gives 404. No browser-language redirect.
 */
class SetLocaleFromUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $prefix = $request->route('locale');

        if ($prefix !== null) {
            abort_unless(is_string($prefix) && Locales::isActive($prefix), 404);
            if ($prefix === Locales::default() && $request->isMethodSafe()) {
                $path = substr($request->getPathInfo(), strlen('/'.$prefix)) ?: '/';
                $query = $request->getQueryString();

                return redirect()->to($path.($query !== null ? '?'.$query : ''), 301);
            }
            abort_if($prefix === Locales::default(), 404);
            $request->route()?->forgetParameter('locale');
        }

        Locales::apply(is_string($prefix) ? $prefix : Locales::default());

        return $next($request);
    }
}
