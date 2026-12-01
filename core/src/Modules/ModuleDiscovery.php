<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules;

/**
 * Finds installed modules:
 *  - Composer packages of type "digitalku-module" (vendor/composer/installed.json)
 *  - extra directories listed in config('dk.modules.paths') (each may be a glob)
 */
class ModuleDiscovery
{
    public const string PACKAGE_TYPE = 'digitalku-module';

    /**
     * @param  list<string>  $extraPaths
     */
    public function __construct(
        private readonly string $vendorPath,
        private readonly array $extraPaths = [],
    ) {}

    /**
     * @return array<string, Module> keyed by module name, sorted by name
     *
     * @throws ModuleException
     */
    public function discover(): array
    {
        $modules = [];

        foreach ($this->candidateDirectories() as $directory) {
            $module = Module::fromDirectory($directory);

            if (isset($modules[$module->name]) && $modules[$module->name]->path !== $module->path) {
                throw ModuleException::duplicate($module->name, $modules[$module->name]->path, $module->path);
            }

            $modules[$module->name] = $module;
        }

        ksort($modules);

        return $modules;
    }

    /**
     * @return list<string>
     */
    private function candidateDirectories(): array
    {
        $directories = [];

        foreach ($this->composerPackages() as $directory) {
            $directories[] = $directory;
        }

        foreach ($this->extraPaths as $pattern) {
            foreach (glob($pattern, GLOB_ONLYDIR) ?: [] as $directory) {
                if (is_file($directory.'/module.json')) {
                    $directories[] = $directory;
                }
            }
        }

        return $directories;
    }

    /**
     * @return list<string>
     */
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
            if (! is_array($package) || ($package['type'] ?? null) !== self::PACKAGE_TYPE) {
                continue;
            }

            $relative = $package['install-path'] ?? null;

            if (is_string($relative)) {
                $directories[] = $this->vendorPath.'/composer/'.$relative;
            }
        }

        return $directories;
    }
}
