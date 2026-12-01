<?php

declare(strict_types=1);

namespace Digitalku\Core\System;

use Digitalku\Core\Digitalku;
use Digitalku\Core\Modules\ModuleManager;
use Digitalku\Core\Support\Label;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Data for Tools → About: versions, modules, theme, license and third-party packages. */
final class About
{
    /** @return array{name: string, title: string, version: string} */
    public static function app(): array
    {
        $file = base_path('app.json');
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $data = is_array($data) ? $data : [];

        return [
            'name' => (string) ($data['name'] ?? config('dk.app')),
            'title' => isset($data['title']) ? Label::from(is_array($data['title']) ? array_map('strval', $data['title']) : (string) $data['title'])->resolve() : (string) config('app.name'),
            'version' => (string) ($data['version'] ?? '—'),
        ];
    }

    /** @return array<string, string> label → value */
    public static function environment(): array
    {
        try {
            $db = DB::connection()->getDriverName().' '.DB::connection()->getServerVersion();
        } catch (Throwable) {
            $db = (string) config('database.default');
        }

        return [
            'Digitalku Core' => Digitalku::version(),
            'Laravel' => app()->version(),
            'PHP' => PHP_VERSION,
            __('dk::about.database') => $db,
            __('dk::about.environment') => (string) app()->environment(),
            __('dk::about.timezone') => (string) config('app.timezone'),
            __('dk::about.queue') => (string) config('queue.default'),
            __('dk::about.cache') => (string) config('cache.default'),
        ];
    }

    /** @return list<array{name: string, title: string, version: string, enabled: bool}> */
    public static function modules(): array
    {
        try {
            $manager = app(ModuleManager::class);
            $out = [];
            foreach ($manager->all() as $module) {
                $out[] = [
                    'name' => $module->name,
                    'title' => $module->title !== [] ? Label::from($module->title)->resolve() : $module->name,
                    'version' => $module->version,
                    'enabled' => $manager->isEnabled($module->name),
                ];
            }

            return $out;
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array{title: string, version: string}|null */
    public static function theme(): ?array
    {
        $manager = app(ThemeManager::class);
        $name = $manager->activeName();
        $theme = $name !== null ? $manager->find($name) : null;

        return $theme === null ? null : ['title' => $theme->title->resolve(), 'version' => $theme->version];
    }

    /** @return list<array{name: string, version: string, license: string}> Composer packages (production) */
    public static function packages(): array
    {
        $file = base_path('vendor/composer/installed.json');
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $packages = is_array($data) ? ($data['packages'] ?? $data) : [];
        $dev = is_array($data) ? (array) ($data['dev-package-names'] ?? []) : [];

        $out = [];
        foreach (is_array($packages) ? $packages : [] as $package) {
            if (! is_array($package) || ! is_string($package['name'] ?? null) || in_array($package['name'], $dev, true)) {
                continue;
            }
            $out[] = [
                'name' => $package['name'],
                'version' => (string) ($package['pretty_version'] ?? $package['version'] ?? ''),
                'license' => implode(', ', array_map('strval', (array) ($package['license'] ?? []))),
            ];
        }
        usort($out, fn ($a, $b) => $a['name'] <=> $b['name']);

        return $out;
    }
}
