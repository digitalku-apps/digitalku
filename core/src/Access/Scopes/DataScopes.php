<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Scopes;

use Digitalku\Core\Access\PermissionRegistry;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/**
 * Scope assignments per user + role (dk_role_scopes) and the query filter
 * built from them.
 *
 * Rules: Super Admin is never restricted. Only roles that matter for the model
 * are considered (roles holding its `dataScopePermission()`, or all roles except
 * the base "user" role). If any of those roles has no applicable scope, the
 * user is unrestricted; otherwise the scopes of all roles are OR-ed.
 */
class DataScopes
{
    public const TABLE = 'dk_role_scopes';

    /** @var array<int|string, array<string, array<string, list<int|string>>>> user → role → type → ids */
    private array $cache = [];

    public function __construct(
        private readonly ConnectionResolverInterface $db,
        private readonly ScopeRegistry $registry,
    ) {}

    /** @return array<string, array<string, list<int|string>>> role name → type → ids */
    public function assignments(Model $user): array
    {
        $id = $user->getKey();

        if (! isset($this->cache[$id])) {
            $roles = $this->roleNames();
            $rows = $this->db->connection()->table(self::TABLE)->where('user_id', $id)->get();

            $map = [];
            foreach ($rows as $row) {
                $role = $roles[$row->role_id] ?? null;
                if ($role !== null) {
                    $map[$role][(string) $row->scope_type] = array_values((array) json_decode((string) ($row->scope_ids ?? '[]'), true));
                }
            }
            $this->cache[$id] = $map;
        }

        return $this->cache[$id];
    }

    /**
     * Replace the scopes of one role of a user.
     *
     * @param  array<string, list<int|string>>  $scopes  type → ids ("self" => [])
     */
    public function set(Model $user, string $role, array $scopes): void
    {
        $roleId = array_search($role, $this->roleNames(), true);
        if ($roleId === false) {
            return;
        }

        $table = $this->db->connection()->table(self::TABLE);
        $table->clone()->where('user_id', $user->getKey())->where('role_id', $roleId)->delete();

        foreach ($scopes as $type => $ids) {
            if ($this->registry->get($type) === null) {
                continue;
            }
            $table->clone()->insert([
                'user_id' => $user->getKey(),
                'role_id' => $roleId,
                'scope_type' => $type,
                'scope_ids' => json_encode($ids),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        unset($this->cache[$user->getKey()]);
    }

    /** Remove scopes of roles the user no longer has. */
    public function prune(Model $user): void
    {
        $roleIds = method_exists($user, 'roles') ? $user->roles()->pluck('id')->all() : [];
        $this->db->connection()->table(self::TABLE)->where('user_id', $user->getKey())->whereNotIn('role_id', $roleIds)->delete();
        unset($this->cache[$user->getKey()]);
    }

    /**
     * Apply the user's scopes to a query of a model using HasDataScope.
     *
     * @template TModel of Model
     *
     * @param  Builder<covariant TModel>  $query
     * @param  array<string, string>  $columns  scope type → column
     */
    public function apply(Builder $query, Model $user, array $columns, ?string $permission): void
    {
        if (method_exists($user, 'hasRole') && $user->hasRole(PermissionRegistry::SUPER_ADMIN)) {
            return;
        }

        $conditions = $this->conditions($user, $columns, $permission);
        if ($conditions === null) {
            return;
        }

        $query->where(function (Builder $q) use ($conditions, $query) {
            if ($conditions === []) {
                $q->whereRaw('1 = 0');

                return;
            }
            foreach ($conditions as [$column, $ids]) {
                $q->orWhereIn($query->qualifyColumn($column), $ids);
            }
        });
    }

    /**
     * @param  array<string, string>  $columns
     * @return list<array{0: string, 1: list<int|string>}>|null null = unrestricted
     */
    public function conditions(Model $user, array $columns, ?string $permission): ?array
    {
        $assignments = $this->assignments($user);
        $roles = $this->relevantRoles($user, $permission);
        $conditions = [];

        foreach ($roles as $role) {
            $roleConditions = [];

            foreach ($assignments[$role] ?? [] as $type => $ids) {
                if ($type === ScopeRegistry::SELF && isset($columns[ScopeRegistry::SELF])) {
                    $roleConditions[] = [$columns[ScopeRegistry::SELF], [$user->getKey()]];

                    continue;
                }
                if (isset($columns[$type])) {
                    $roleConditions[] = [$columns[$type], $ids];

                    continue;
                }
                // Hierarchy: e.g. "fakultas" ids → "prodi" ids when the model only has prodi_id.
                foreach ($columns as $targetType => $column) {
                    $expanded = $this->registry->get($type)?->expand($targetType, $ids);
                    if ($expanded !== null) {
                        $roleConditions[] = [$column, $expanded];
                    }
                }
            }

            if ($roleConditions === []) {
                return null; // this role sees everything it is allowed to
            }

            array_push($conditions, ...$roleConditions);
        }

        return $roles === [] ? null : $conditions;
    }

    /** @return list<string> */
    private function relevantRoles(Model $user, ?string $permission): array
    {
        if (! method_exists($user, 'getRoleNames')) {
            return [];
        }

        /** @var list<string> $names */
        $names = $user->getRoleNames()->all();

        if ($permission === null) {
            return array_values(array_diff($names, [PermissionRegistry::USER]));
        }

        return array_values(array_filter($names, function (string $name) use ($permission) {
            $role = Role::findByName($name, 'web');

            return $role->hasPermissionTo($permission);
        }));
    }

    /** @return array<int|string, string> id → name */
    private function roleNames(): array
    {
        return $this->db->connection()->table((string) config('permission.table_names.roles', 'dk_roles'))->pluck('name', 'id')->all();
    }

    public function flush(): void
    {
        $this->cache = [];
    }
}
