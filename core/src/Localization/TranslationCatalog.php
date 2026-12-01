<?php

declare(strict_types=1);

namespace Digitalku\Core\Localization;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * Every translatable text of core, modules and app, with the original file
 * value and the override per locale. Keys are "group.key" for the app and
 * "namespace::group.key" for core (dk) and modules.
 */
class TranslationCatalog
{
    public function __construct(private readonly TranslationOverrides $overrides) {}

    /** @return array<string, string> namespace → base path ("*" = app) */
    public function namespaces(): array
    {
        $paths = ['*' => lang_path()];
        foreach ($this->files()->namespaces() as $namespace => $path) {
            $paths[(string) $namespace] = (string) $path;
        }

        return $paths;
    }

    /** @return list<string> PHP language file names of a namespace */
    public function groups(string $namespace): array
    {
        $base = $this->namespaces()[$namespace] ?? null;
        if ($base === null || ! is_dir($base)) {
            return [];
        }

        $groups = [];
        foreach (array_keys(Locales::all()) as $locale) {
            foreach (File::glob($base.'/'.$locale.'/*.php') as $file) {
                $groups[] = pathinfo($file, PATHINFO_FILENAME);
            }
        }
        $groups = array_values(array_unique($groups));
        sort($groups);

        return $groups;
    }

    /** @return array<string, string> dotted key → text from the files only */
    public function original(string $locale, string $namespace, string $group): array
    {
        $lines = $this->files()->load($locale, $group, $namespace === '*' ? '*' : $namespace);

        return array_filter(Arr::dot($lines), fn ($v) => is_string($v));
    }

    /**
     * Rows for the Translations page.
     *
     * @param  list<string>  $locales
     * @return list<array{key: string, values: array<string, string>, original: array<string, string>, changed: array<string, bool>}>
     */
    public function rows(string $namespace, string $group, array $locales): array
    {
        $original = [];
        $changed = [];
        $keys = [];

        foreach ($locales as $locale) {
            $original[$locale] = $this->original($locale, $namespace, $group);
            $changed[$locale] = $this->overrides->group($locale, $namespace, $group);
            array_push($keys, ...array_keys($original[$locale]), ...array_keys($changed[$locale]));
        }

        $rows = [];
        foreach (array_values(array_unique($keys)) as $key) {
            $row = ['key' => (string) $key, 'values' => [], 'original' => [], 'changed' => []];
            foreach ($locales as $locale) {
                $row['original'][$locale] = $original[$locale][$key] ?? '';
                $row['changed'][$locale] = array_key_exists($key, $changed[$locale]);
                $row['values'][$locale] = $changed[$locale][$key] ?? $row['original'][$locale];
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /** @return array<string, string> full key → effective text */
    public function effective(string $locale): array
    {
        $out = [];
        foreach (array_keys($this->namespaces()) as $namespace) {
            foreach ($this->groups($namespace) as $group) {
                $values = array_replace($this->original($locale, $namespace, $group), $this->overrides->group($locale, $namespace, $group));
                foreach ($values as $key => $value) {
                    $out[self::fullKey($namespace, $group, (string) $key)] = $value;
                }
            }
        }
        ksort($out);

        return $out;
    }

    /**
     * Keys that have a text in the reference locale but not in $locale.
     *
     * @return list<string>
     */
    public function missing(string $locale, string $reference): array
    {
        $have = $this->effective($locale);

        return array_values(array_keys(array_filter(
            $this->effective($reference),
            fn ($value, $key) => $value !== '' && ($have[$key] ?? '') === '',
            ARRAY_FILTER_USE_BOTH,
        )));
    }

    /**
     * Store imported texts as overrides (texts equal to the file are not stored).
     *
     * @param  array<array-key, mixed>  $texts  full key → text
     * @return int number of keys changed
     */
    public function import(string $locale, array $texts): int
    {
        $count = 0;
        foreach ($texts as $fullKey => $text) {
            if (! is_string($fullKey) || ! is_string($text) || ($parsed = self::parse($fullKey)) === null) {
                continue;
            }
            [$namespace, $group, $key] = $parsed;
            if (! in_array($group, $this->groups($namespace), true)) {
                continue;
            }
            $original = $this->original($locale, $namespace, $group)[$key] ?? null;
            $current = $this->overrides->group($locale, $namespace, $group)[$key] ?? $original;
            if ($current === $text) {
                continue;
            }
            $this->overrides->set($locale, $namespace, $group, $key, $text === $original ? null : $text);
            $count++;
        }

        return $count;
    }

    public static function fullKey(string $namespace, string $group, string $key): string
    {
        return ($namespace === '*' ? '' : $namespace.'::').$group.'.'.$key;
    }

    /** @return array{0: string, 1: string, 2: string}|null namespace, group, key */
    public static function parse(string $fullKey): ?array
    {
        $namespace = '*';
        if (str_contains($fullKey, '::')) {
            [$namespace, $fullKey] = explode('::', $fullKey, 2);
        }
        if (! str_contains($fullKey, '.')) {
            return null;
        }
        [$group, $key] = explode('.', $fullKey, 2);

        return $namespace !== '' && $group !== '' && $key !== '' ? [$namespace, $group, $key] : null;
    }

    private function files(): Loader
    {
        // Namespaces (dk::, modules) are registered when the translator resolves.
        $loader = app('translator')->getLoader();

        return $loader instanceof DatabaseLoader ? $loader->files() : $loader;
    }
}
