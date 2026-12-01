<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Scopes;

/** Data scope types. Core provides "self" (only the user's own records). */
class ScopeRegistry
{
    public const SELF = 'self';

    /** @var array<string, ScopeType> */
    private array $types = [];

    /** @var array<string, list<string>> role → scope types offered when assigning it */
    private array $roleScopes = [];

    public function __construct()
    {
        $this->type(self::SELF, 'dk::access.scopes.self');
    }

    /** @param  string|array<string, string>  $label */
    public function type(string $key, string|array $label): ScopeType
    {
        return $this->types[$key] = new ScopeType($key, $label);
    }

    public function get(string $key): ?ScopeType
    {
        return $this->types[$key] ?? null;
    }

    /** @return array<string, ScopeType> */
    public function types(): array
    {
        return $this->types;
    }

    /**
     * Scope types offered in the user form when a role is assigned
     * (e.g. kaprodi → prodi, mahasiswa → self).
     *
     * @param  list<string>  $types
     */
    public function forRole(string $role, array $types): self
    {
        $this->roleScopes[$role] = $types;

        return $this;
    }

    /** @return list<ScopeType> */
    public function typesForRole(string $role): array
    {
        return array_values(array_filter(array_map(fn (string $t) => $this->get($t), $this->roleScopes[$role] ?? [])));
    }
}
