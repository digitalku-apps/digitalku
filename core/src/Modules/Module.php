<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules;

use JsonException;

/**
 * Metadata of a Digitalku module, read from its module.json.
 */
final readonly class Module
{
    /**
     * @param  array<string, string>  $title  locale => text
     * @param  array<string, string>  $description  locale => text
     * @param  array<string, string>  $requiredModules  module name => version constraint
     */
    public function __construct(
        public string $name,
        public string $version,
        public string $path,
        public ?string $provider = null,
        public array $title = [],
        public array $description = [],
        public ?string $requiredCore = null,
        public array $requiredModules = [],
    ) {}

    /**
     * @throws ModuleException
     */
    public static function fromDirectory(string $path): self
    {
        $file = rtrim($path, '/').'/module.json';

        if (! is_file($file)) {
            throw ModuleException::manifestMissing($path);
        }

        try {
            $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw ModuleException::manifestInvalid($file, $e->getMessage());
        }

        if (! is_array($data) || ! isset($data['name'], $data['version']) || ! is_string($data['name']) || ! is_string($data['version'])) {
            throw ModuleException::manifestInvalid($file, '"name" and "version" are required strings');
        }

        $requires = is_array($data['requires'] ?? null) ? $data['requires'] : [];

        return new self(
            name: $data['name'],
            version: $data['version'],
            path: realpath($path) ?: $path,
            provider: is_string($data['provider'] ?? null) ? $data['provider'] : null,
            title: self::stringMap($data['title'] ?? []),
            description: self::stringMap($data['description'] ?? []),
            requiredCore: is_string($requires['core'] ?? null) ? $requires['core'] : null,
            requiredModules: self::stringMap($requires['modules'] ?? []),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            version: (string) $data['version'],
            path: (string) $data['path'],
            provider: isset($data['provider']) ? (string) $data['provider'] : null,
            title: self::stringMap($data['title'] ?? []),
            description: self::stringMap($data['description'] ?? []),
            requiredCore: isset($data['requiredCore']) ? (string) $data['requiredCore'] : null,
            requiredModules: self::stringMap($data['requiredModules'] ?? []),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'version' => $this->version,
            'path' => $this->path,
            'provider' => $this->provider,
            'title' => $this->title,
            'description' => $this->description,
            'requiredCore' => $this->requiredCore,
            'requiredModules' => $this->requiredModules,
        ];
    }

    public function title(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $this->title[$locale] ?? $this->title['en'] ?? $this->name;
    }

    public function migrationsPath(): string
    {
        return $this->path.'/database/migrations';
    }

    /**
     * @return array<string, string>
     */
    private static function stringMap(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $key => $item) {
            if (is_string($key) && is_string($item)) {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
