<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\System\Maintenance;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Frontend shows the maintenance page (theme's if it has one), API answers 503. */
final class CheckMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Maintenance::enabled() || Maintenance::bypasses($request)) {
            return $next($request);
        }

        // runs before the route's locale middleware: take the language from the URL prefix
        Locales::apply(Locales::resolve($request->segment(1)));

        $headers = [];
        if (($eta = Maintenance::eta()) !== null && $eta->isFuture()) {
            $headers['Retry-After'] = (string) max(60, (int) now()->diffInSeconds($eta));
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => Maintenance::message()], 503, $headers);
        }

        $view = app(ThemeManager::class)->hasView('maintenance') ? ThemeManager::NAMESPACE.'::maintenance' : 'dk::maintenance';

        return response()->view($view, ['title' => Maintenance::title(), 'message' => Maintenance::message(), 'eta' => Maintenance::eta()], 503, $headers);
    }
}
