<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Middleware;

use Closure;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Settings → Appearance → Public website. "off": the home page goes to the
 * sign-in page and other frontend pages give 404 (for campuses that run their
 * own website or are still building a theme). "redirect": every frontend page
 * goes to the campus's own website. Staff who manage the appearance still see
 * the site, so a theme can be built and previewed while it is closed.
 */
class FrontendGate
{
    public const SETTING = 'appearance.frontend.mode';

    public function __construct(private readonly ThemeManager $themes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $mode = (string) setting(self::SETTING, 'theme');
        if ($mode === 'theme' || $this->themes->canManage()) {
            return $next($request);
        }

        $url = trim((string) setting('appearance.frontend.redirect_url', ''));
        if ($mode === 'redirect' && filter_var($url, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $url) === 1) {
            return redirect()->away($url);
        }

        $path = trim($request->getPathInfo(), '/');

        // Home is "/" or "/{locale}" (the locale parameter is already removed from the route here).
        return $path === '' || Locales::isActive($path) ? redirect()->route('dk.login') : abort(404);
    }
}
