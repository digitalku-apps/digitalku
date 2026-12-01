<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Theme;

use Digitalku\Core\Theme\ThemeManager;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves theme assets (and screenshots) when they are not published to
 * public/themes, e.g. on hosting where public/ is read-only.
 */
final class ThemeAssetController
{
    private const TYPES = [
        'css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'json' => 'application/json', 'map' => 'application/json',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'mp4' => 'video/mp4', 'webm' => 'video/webm',
    ];

    public function __invoke(ThemeManager $themes, string $theme, string $path): BinaryFileResponse
    {
        $definition = $themes->find($theme);
        abort_if($definition === null, 404);

        $isScreenshot = $path === 'screenshot' && $definition->screenshot() !== null;
        $base = realpath($isScreenshot ? $definition->path : $definition->assetPath());
        $file = realpath(($base ?: '/nonexistent').'/'.($isScreenshot ? $definition->screenshot() : $path));
        $type = self::TYPES[strtolower(pathinfo((string) $file, PATHINFO_EXTENSION))] ?? null;

        abort_if($base === false || $file === false || ! str_starts_with($file, $base.DIRECTORY_SEPARATOR) || ! is_file($file) || $type === null, 404);

        return response()->file($file, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
