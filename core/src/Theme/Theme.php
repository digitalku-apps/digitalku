<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Digitalku\Core\Support\Label;
use JsonException;

/** A frontend theme folder described by theme.json (presentation only: Blade, CSS, JS, images). */
final class Theme
{
    /**
     * @param  list<string>  $pages
     * @param  list<string>  $layouts
     * @param  array<string, array<string, mixed>>  $options
     */
    public function __construct(
        public readonly string $name,
        public readonly string $path,
        public readonly Label $title,
        public readonly string $version,
        public readonly ?string $app,
        public readonly ?string $requiredCore,
        public readonly ?string $author,
        public readonly array $pages,
        public readonly array $layouts,
        public readonly array $options,
        public readonly bool $rtl,
        public readonly ?Label $description = null,
    ) {}

    public static function fromDirectory(string $path): self
    {
        $file = $path.'/theme.json';
        if (! is_file($file)) {
            throw new ThemeException("theme.json not found in {$path}");
        }

        try {
            $data = json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new ThemeException("Invalid theme.json in {$path}: {$e->getMessage()}");
        }

        if (! is_array($data) || ! is_string($data['name'] ?? null) || ! is_string($data['version'] ?? null)
            || preg_match('/^[a-z0-9][a-z0-9-]*$/', $data['name']) !== 1) {
            throw new ThemeException("Invalid theme.json in {$path}: \"name\" (a-z, 0-9, -) and \"version\" are required");
        }

        $label = fn (mixed $v): ?Label => is_string($v) || (is_array($v) && $v !== []) ? Label::from(array_map('strval', (array) $v)) : null;
        $strings = fn (mixed $v): array => array_values(array_filter((array) $v, 'is_string'));
        $layouts = $strings($data['layouts'] ?? []);

        return new self(
            name: $data['name'],
            path: rtrim($path, '/'),
            title: $label($data['title'] ?? null) ?? Label::from($data['name']),
            version: $data['version'],
            app: is_string($data['app'] ?? null) ? $data['app'] : null,
            requiredCore: is_string($data['requires']['core'] ?? null) ? $data['requires']['core'] : null,
            author: is_string($data['author'] ?? null) ? $data['author'] : null,
            pages: $strings($data['pages'] ?? []),
            layouts: in_array('default', $layouts, true) ? $layouts : ['default', ...$layouts],
            options: array_filter((array) ($data['options'] ?? []), fn ($o, $k) => is_array($o) && is_string($k), ARRAY_FILTER_USE_BOTH),
            rtl: (bool) ($data['rtl'] ?? false),
            description: $label($data['description'] ?? null),
        );
    }

    public function viewPath(): string
    {
        return $this->path.'/views';
    }

    public function assetPath(): string
    {
        return $this->path.'/assets';
    }

    public function screenshot(): ?string
    {
        foreach (['screenshot.png', 'screenshot.jpg', 'screenshot.webp'] as $file) {
            if (is_file($this->path.'/'.$file)) {
                return $file;
            }
        }

        return null;
    }

    public function hasLayout(string $layout): bool
    {
        return in_array($layout, $this->layouts, true);
    }

    /** Settings card key holding this theme's options (kept per theme). */
    public function optionsCard(): string
    {
        return 'theme_'.str_replace('-', '_', $this->name);
    }
}
