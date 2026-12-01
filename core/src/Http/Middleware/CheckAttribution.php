<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Attribution\Attribution;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Checks full HTML pages for the license credit (see Attribution). */
final class CheckAttribution
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('_theme/*', 'up')) {
            return $next($request);
        }

        $area = Attribution::area($request);
        try {
            $blocked = Attribution::isBlocked($area);
        } catch (Throwable) {
            return $next($request); // not installed yet
        }

        $response = $next($request);
        $present = null;

        if ($this->checkable($request, $response)) {
            $present = Attribution::present((string) $response->getContent());
            try {
                $present ? Attribution::restored($area) : Attribution::missing($area, '/'.ltrim($request->path(), '/'));
            } catch (Throwable $e) {
                report($e);
            }
        }

        if ($blocked && $present !== true) {
            Attribution::blockedServed($area);

            return response()->view('dk::attribution', ['violation' => Attribution::violation($area)], 503);
        }

        return $response;
    }

    /** Successful full HTML page rendered by the app. */
    private function checkable(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && $response instanceof IlluminateResponse
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && str_contains((string) $response->getContent(), '</body>');
    }
}
