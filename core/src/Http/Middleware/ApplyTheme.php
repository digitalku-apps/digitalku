<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Resolve the theme for this request (an admin's preview needs the session). */
final class ApplyTheme
{
    public function __construct(private readonly ThemeManager $themes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->themes->refresh();

        return $next($request);
    }
}
