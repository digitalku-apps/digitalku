<?php

declare(strict_types=1);

namespace Digitalku\Core\Access;

/**
 * Narrows what the current request may do, below the user's own permissions
 * (e.g. an API token created with only some of them). Applies to every
 * registered permission, Super Admin included; other abilities (policies,
 * gates) are checked as usual. One instance per request.
 */
class AbilityLimit
{
    /** @var list<string>|null null = not limited */
    private ?array $allowed = null;

    public function __construct(private readonly PermissionRegistry $permissions) {}

    /** @param  list<string>  $permissions */
    public function limitTo(array $permissions): void
    {
        $this->allowed = $permissions;
    }

    public function clear(): void
    {
        $this->allowed = null;
    }

    public function active(): bool
    {
        return $this->allowed !== null;
    }

    /** @return list<string>|null */
    public function allowed(): ?array
    {
        return $this->allowed;
    }

    public function denies(string $ability): bool
    {
        return $this->allowed !== null
            && ! in_array($ability, $this->allowed, true)
            && in_array($ability, $this->permissions->names(), true);
    }
}
