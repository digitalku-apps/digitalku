<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

/**
 * Finds themes:
 *  - Composer packages of type "digitalku-theme": the package folder itself
 *    or each sub-folder containing a theme.json (one repo per app, several themes)
 *  - extra directories from config('dk.themes.paths') (globs)
 */
class ThemeDiscovery
{
    public const string PACKAGE_TYPE = 'digitalku-theme';

    /** @param  list<string>  $extraPaths */
    public function __construct(
        private readonly string $vendorPath,
        private readonly array $extraPaths = [],
    ) {}

    /** @return array<string, Theme|ThemeException> keyed by theme name (or folder for broken ones) */
    public function discover(): array
    {
        $themes = [];

        foreach ($this->candidateDirectories() as $directory) {
            try {
                $theme = Theme::fromDirectory($directory);
                $themes[$theme->name] ??= $theme;
            } catch (ThemeException $e) {
                $themes[basename($directory)] ??= $e;
            }
        }

        ksort($themes);

        return $themes;
    }

    /** @return list<string> */
    private function candidateDirectories(): array
    {
        $roots = $this->composerPackages();
        foreach ($this->extraPaths as $pattern) {
            array_push($roots, ...(glob($pattern, GLOB_ONLYDIR) ?: []));
        }

        $directories = [];
        foreach ($roots as $root) {
            $root = rtrim((string) realpath($root) ?: $root, '/');
            if (is_file($root.'/theme.json')) {
                $directories[] = $root;

                continue;
            }
            foreach (glob($root.'/*/theme.json') ?: [] as $manifest) {
                $directories[] = dirname($manifest);
            }
        }

        return array_values(array_unique($directories));
    }

    /** @return list<string> */
    private function composerPackages(): array
    {
        $installed = $this->vendorPath.'/composer/installed.json';
        if (! is_file($installed)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($installed), true);
        $packages = is_array($data) ? ($data['packages'] ?? $data) : [];
        $directories = [];

        foreach (is_array($packages) ? $packages : [] as $package) {
            if (is_array($package) && ($package['type'] ?? null) === self::PACKAGE_TYPE && is_string($package['install-path'] ?? null)) {
                $directories[] = $this->vendorPath.'/composer/'.$package['install-path'];
            }
        }

        return $directories;
    }
}
