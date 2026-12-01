<?php

declare(strict_types=1);

namespace Digitalku\Core\Localization;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;

/**
 * Indonesian and Arabic for Laravel's own messages (validation, auth,
 * pagination, passwords). Placed after the framework's lang folder and
 * before the app's, so an app can still override any line.
 */
final class LaravelTranslations
{
    public static function path(): string
    {
        return dirname(__DIR__, 2).'/lang/laravel';
    }

    public static function apply(Loader $loader, Filesystem $files): Loader
    {
        if (! $loader instanceof FileLoader || in_array(self::path(), $loader->paths(), true)) {
            return $loader;
        }

        $paths = $loader->paths();
        $framework = array_shift($paths);
        $ordered = $framework === null ? [self::path()] : [$framework, self::path(), ...$paths];

        $rebuilt = new FileLoader($files, $ordered);
        foreach ($loader->jsonPaths() as $path) {
            $rebuilt->addJsonPath($path);
        }
        foreach ($loader->namespaces() as $namespace => $hint) {
            $rebuilt->addNamespace($namespace, $hint);
        }

        return $rebuilt;
    }
}
