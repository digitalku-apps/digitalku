<?php

declare(strict_types=1);

namespace Digitalku\Core\Access;

use Digitalku\Core\Support\Label;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Collects roles and permissions declared by core, modules and the app,
 * and synchronises them into the database.
 *
 * Sync never removes grants an administrator changed: default grants are
 * applied only to permissions that are created during that sync. It runs in
 * one transaction, so a failed sync leaves nothing half-done and the next
 * sync creates and grants everything again.
 */
class PermissionRegistry
{
    public const string SUPER_ADMIN = 'super-admin';

    public const string ADMIN = 'admin';

    public const string USER = 'user';

    /** @var array<string, PermissionGroup> */
    private array $groups = [];

    /** @var array<string, array{label: Label, system: bool}> */
    private array $roles = [];

    /** @var array<string, array{allow: list<string>, except: list<string>}> */
    private array $grants = [];

    public function __construct(private readonly string $guard = 'web') {}

    /**
     * @param  string|array<string, string>  $label
     */
    public function group(string $key, string|array $label): PermissionGroup
    {
        return $this->groups[$key] ??= new PermissionGroup($key, Label::from($label));
    }

    /**
     * Declare a role. System roles cannot be deleted from the UI.
     *
     * @param  string|array<string, string>  $label
     */
    public function role(string $name, string|array $label, bool $system = true): self
    {
        $this->roles[$name] = ['label' => Label::from($label), 'system' => $system];

        return $this;
    }

    /**
     * Default permissions for a role. Patterns support "*" wildcards.
     *
     * @param  string|list<string>  $patterns
     * @param  list<string>  $except
     */
    public function grant(string $role, string|array $patterns, array $except = []): self
    {
        $current = $this->grants[$role] ?? ['allow' => [], 'except' => []];

        $this->grants[$role] = [
            'allow' => [...$current['allow'], ...(array) $patterns],
            'except' => [...$current['except'], ...$except],
        ];

        return $this;
    }

    /**
     * @return array<string, PermissionGroup>
     */
    public function groups(): array
    {
        return $this->groups;
    }

    /**
     * @return array<string, array{label: Label, system: bool}>
     */
    public function roles(): array
    {
        return $this->roles;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->groups as $group) {
            array_push($names, ...$group->names());
        }

        return array_values(array_unique($names));
    }

    /** Translated label of a registered role; custom roles show their name. */
    public function roleLabel(string $name): string
    {
        return isset($this->roles[$name]) ? $this->roles[$name]['label']->resolve() : $name;
    }

    public function isSystemRole(string $name): bool
    {
        return $this->roles[$name]['system'] ?? false;
    }

    /**
     * Default permissions of a role among the given permission names.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function defaultsFor(string $role, array $names): array
    {
        $grant = $this->grants[$role] ?? null;

        if ($grant === null) {
            return [];
        }

        return array_values(array_filter(
            $names,
            fn (string $name) => Str::is($grant['allow'], $name) && ! Str::is($grant['except'], $name),
        ));
    }

    /**
     * @return array{roles: list<string>, permissions: list<string>, pruned: list<string>}
     */
    public function sync(bool $prune = false): array
    {
        // A cache from before (e.g. another database) must not decide what exists.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        try {
            return DB::transaction(fn () => $this->syncNow($prune));
        } finally {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    /**
     * @return array{roles: list<string>, permissions: list<string>, pruned: list<string>}
     */
    private function syncNow(bool $prune): array
    {
        $createdRoles = [];
        $createdPermissions = [];
        $pruned = [];

        foreach (array_keys($this->roles) as $name) {
            $role = Role::findOrCreate($name, $this->guard);

            if ($role->wasRecentlyCreated) {
                $createdRoles[] = $name;
            }
        }

        $existing = Permission::query()->where('guard_name', $this->guard)->pluck('name')->all();

        foreach (array_diff($this->names(), $existing) as $name) {
            Permission::create(['name' => $name, 'guard_name' => $this->guard]);
            $createdPermissions[] = $name;
        }

        if ($createdPermissions !== []) {
            foreach (array_keys($this->grants) as $roleName) {
                $defaults = $this->defaultsFor($roleName, $createdPermissions);

                if ($defaults !== []) {
                    Role::findOrCreate($roleName, $this->guard)->givePermissionTo($defaults);
                }
            }
        }

        if ($prune) {
            $pruned = array_values(array_diff($existing, $this->names()));
            Permission::query()->where('guard_name', $this->guard)->whereIn('name', $pruned)->delete();
        }

        return ['roles' => $createdRoles, 'permissions' => $createdPermissions, 'pruned' => $pruned];
    }
}
