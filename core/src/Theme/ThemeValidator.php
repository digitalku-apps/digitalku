<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Composer\Semver\Semver;
use Digitalku\Core\Digitalku;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use UnexpectedValueException;

/**
 * Checks done before a theme may be activated (spec 05 §2): matching core
 * version and app, no PHP files and no raw PHP inside Blade.
 */
final class ThemeValidator
{
    /** Blade directives that run arbitrary PHP or import classes. */
    private const FORBIDDEN = '/(<\?php|<\?=|@php\b|@endphp\b|@inject\b|@use\b|@eval\b)/i';

    /** Option types a theme may declare (rendered by the settings page). */
    public const OPTION_TYPES = ['text', 'textarea', 'number', 'url', 'email', 'toggle', 'select', 'radio', 'color', 'image'];

    /** @return list<string> problems; empty when the theme is valid */
    public function validate(Theme $theme, ?string $app = null): array
    {
        $errors = [];
        $app ??= (string) config('dk.app');

        if ($theme->app !== null && $theme->app !== $app) {
            $errors[] = __('dk::theme.errors.app', ['app' => $theme->app]);
        }

        if ($theme->requiredCore !== null) {
            try {
                if (! Semver::satisfies(Digitalku::version(), $theme->requiredCore)) {
                    $errors[] = __('dk::theme.errors.core', ['required' => $theme->requiredCore, 'version' => Digitalku::version()]);
                }
            } catch (UnexpectedValueException) {
                $errors[] = __('dk::theme.errors.core', ['required' => $theme->requiredCore, 'version' => Digitalku::version()]);
            }
        }

        if (! is_file($theme->viewPath().'/layouts/default.blade.php')) {
            $errors[] = __('dk::theme.errors.layout');
        }

        foreach ($theme->options as $key => $option) {
            if (preg_match('/^[a-z][a-z0-9_]*$/', $key) !== 1 || ! in_array($option['type'] ?? null, self::OPTION_TYPES, true)) {
                $errors[] = __('dk::theme.errors.option', ['option' => $key]);
            }
        }

        foreach ($this->files($theme->path) as $file) {
            $relative = ltrim(substr($file->getPathname(), strlen($theme->path)), '/');
            $name = $file->getFilename();

            if ($file->isLink()) {
                $errors[] = __('dk::theme.errors.symlink', ['file' => $relative]);
            } elseif (str_ends_with($name, '.blade.php')) {
                if (preg_match(self::FORBIDDEN, (string) file_get_contents($file->getPathname()), $m) === 1) {
                    $errors[] = __('dk::theme.errors.raw_php', ['file' => $relative, 'code' => $m[1]]);
                }
            } elseif (preg_match('/\.(php\d?|phtml|phar)$/i', $name) === 1 || $name === '.htaccess') {
                $errors[] = __('dk::theme.errors.php_file', ['file' => $relative]);
            }
        }

        return $errors;
    }

    /** @return iterable<SplFileInfo> */
    private function files(string $path): iterable
    {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() || $file->isLink()) {
                yield $file;
            }
        }
    }
}
