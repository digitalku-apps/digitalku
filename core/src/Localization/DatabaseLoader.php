<?php

declare(strict_types=1);

namespace Digitalku\Core\Localization;

use Illuminate\Contracts\Translation\Loader;
use Illuminate\Support\Arr;

/** Wraps the file loader: overrides from the Translations page win (spec 06 §2). */
class DatabaseLoader implements Loader
{
    public function __construct(
        private readonly Loader $files,
        private readonly TranslationOverrides $overrides,
    ) {}

    /** @return array<array-key, mixed> */
    public function load($locale, $group, $namespace = null): array
    {
        $lines = $this->files->load($locale, $group, $namespace);
        $changed = $this->overrides->group($locale, $namespace ?? '*', $group);

        if ($changed === []) {
            return $lines;
        }

        // JSON strings ("*" group) use whole sentences as keys: no dot nesting.
        if ($group === '*' && ($namespace ?? '*') === '*') {
            return array_replace($lines, $changed);
        }

        foreach ($changed as $key => $value) {
            Arr::set($lines, $key, $value);
        }

        return $lines;
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->files->addJsonPath($path);
    }

    /** @return array<string, string> */
    public function namespaces(): array
    {
        return $this->files->namespaces();
    }

    /** The wrapped file loader (to read original texts). */
    public function files(): Loader
    {
        return $this->files;
    }
}
