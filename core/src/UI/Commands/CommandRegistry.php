<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Commands;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Sources for the command palette (Ctrl/Cmd + K). A source receives the query
 * (may be empty) and the user and returns Commands — e.g. a module searching
 * students by NIM.
 */
class CommandRegistry
{
    public const LIMIT_PER_SOURCE = 8;

    /** @var array<string, Closure(string, ?Authenticatable): iterable<Command>> */
    private array $sources = [];

    /** @param  Closure(string $query, ?Authenticatable $user): iterable<Command>  $source */
    public function source(string $key, Closure $source): self
    {
        $this->sources[$key] = $source;

        return $this;
    }

    public function remove(string $key): self
    {
        unset($this->sources[$key]);

        return $this;
    }

    /** @return list<Command> */
    public function search(string $query, ?Authenticatable $user): array
    {
        $query = trim($query);
        $results = [];

        foreach ($this->sources as $source) {
            $count = 0;
            foreach ($source($query, $user) as $command) {
                if ($count++ >= self::LIMIT_PER_SOURCE) {
                    break;
                }
                $results[] = $command;
            }
        }

        return $results;
    }

    /** Case-insensitive "contains" helper for sources. */
    public static function matches(string $query, string ...$texts): bool
    {
        if ($query === '') {
            return true;
        }

        $query = mb_strtolower($query);
        foreach ($texts as $text) {
            if (str_contains(mb_strtolower($text), $query)) {
                return true;
            }
        }

        return false;
    }
}
