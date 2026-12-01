<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Scopes;

use Closure;
use Digitalku\Core\Support\Label;

/** A kind of data scope registered by an app (e.g. "prodi", "fakultas"). */
class ScopeType
{
    /** @var (Closure(): array<array-key, string>)|null */
    private ?Closure $options = null;

    /** @var array<string, Closure(list<int|string>): list<int|string>> target type → expander */
    private array $expansions = [];

    /** @param  string|array<string, string>  $label */
    public function __construct(
        public readonly string $key,
        private readonly string|array $label,
    ) {}

    /** @param  Closure(): array<array-key, string>  $options  id → label */
    public function options(Closure $options): self
    {
        $this->options = $options;

        return $this;
    }

    /**
     * Hierarchy: ids of this type also cover ids of another type
     * (a faculty covers its study programs).
     *
     * @param  Closure(list<int|string> $ids): list<int|string>  $expander
     */
    public function expandsTo(string $type, Closure $expander): self
    {
        $this->expansions[$type] = $expander;

        return $this;
    }

    public function getLabel(): string
    {
        return Label::from($this->label)->resolve();
    }

    /** @return array<array-key, string> */
    public function getOptions(): array
    {
        return $this->options !== null ? ($this->options)() : [];
    }

    /** "self" needs no ids. */
    public function needsIds(): bool
    {
        return $this->key !== ScopeRegistry::SELF;
    }

    /**
     * @param  list<int|string>  $ids
     * @return list<int|string>|null null when this type cannot expand to $type
     */
    public function expand(string $type, array $ids): ?array
    {
        return isset($this->expansions[$type]) ? ($this->expansions[$type])($ids) : null;
    }
}
