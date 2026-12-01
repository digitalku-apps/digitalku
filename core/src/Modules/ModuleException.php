<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules;

use RuntimeException;

class ModuleException extends RuntimeException
{
    public static function manifestMissing(string $path): self
    {
        return new self("module.json not found in [{$path}].");
    }

    public static function manifestInvalid(string $file, string $reason): self
    {
        return new self("Invalid module manifest [{$file}]: {$reason}.");
    }

    public static function notFound(string $name): self
    {
        return new self("Module [{$name}] is not installed.");
    }

    public static function duplicate(string $name, string $first, string $second): self
    {
        return new self("Module [{$name}] is found twice: [{$first}] and [{$second}].");
    }

    /**
     * @param  list<string>  $problems
     */
    public static function requirementsNotMet(string $name, array $problems): self
    {
        return new self("Module [{$name}] cannot be enabled: ".implode('; ', $problems).'.');
    }

    /**
     * @param  list<string>  $dependents
     */
    public static function hasDependents(string $name, array $dependents): self
    {
        return new self("Module [{$name}] cannot be disabled because it is required by: ".implode(', ', $dependents).'.');
    }

    /**
     * @param  list<string>  $dependents
     */
    public static function uninstallHasDependents(string $name, array $dependents): self
    {
        return new self("Module [{$name}] cannot be uninstalled because it is required by: ".implode(', ', $dependents).'.');
    }

    public static function notInstalled(string $name): self
    {
        return new self("Module [{$name}] is not installed.");
    }
}
