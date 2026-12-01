<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Roles;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Impersonation;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Create / edit a role with the permission matrix (spec 03 §2 UI). */
class RoleForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'role-form';
    }

    protected function drawerSize(): string
    {
        return 'xl';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'dk::roles.form.create' : 'dk::roles.form.edit');
    }

    protected function schema(): array
    {
        $registry = app(PermissionRegistry::class);
        $system = ! $this->isCreating() && $registry->isSystemRole((string) $this->role()?->name);
        $table = config('permission.table_names.roles', 'roles');

        $name = Field::text('name')->label(__('dk::roles.columns.name'))->required()
            ->rules(['max:50', 'regex:/^[\pL\pN ._-]+$/u'])->unique(is_string($table) ? $table : 'roles')
            ->help(__($system ? 'dk::roles.form.name_system' : 'dk::roles.form.name_help'));

        return [
            Section::make(__('dk::roles.form.role'), [$system ? $name->disabled() : $name]),
            Section::make(__('dk::roles.columns.permissions'), [
                Field::multiselect('permissions')->label(__('dk::roles.columns.permissions'))
                    ->options(array_combine($registry->names(), $registry->names()))
                    ->component('dk::admin.roles.permission-matrix'),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        $role = $this->findRole($id);
        abort_unless(RoleGuard::canEdit($this->actor(), $role), 403);

        return [
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
        ];
    }

    protected function save(array $data): mixed
    {
        abort_if(Impersonation::active(), 403);
        Gate::authorize($this->isCreating() ? 'core.roles.create' : 'core.roles.update');
        $registry = app(PermissionRegistry::class);
        $registry->sync();

        $actor = $this->actor();
        $grantable = RoleGuard::grantable($actor, $registry->names());
        $wanted = array_values(array_intersect(array_map('strval', (array) ($data['permissions'] ?? [])), $grantable));

        if ($this->isCreating()) {
            /** @var class-string<Role> $class */
            $class = app(PermissionRegistrar::class)->getRoleClass();
            $role = $class::create(['name' => trim((string) $data['name']), 'guard_name' => 'web']);
            $before = [];
        } else {
            $role = $this->findRole($this->recordId);
            abort_unless(RoleGuard::canEdit($actor, $role), 403);
            if (! $registry->isSystemRole($role->name) && isset($data['name'])) {
                $role->forceFill(['name' => trim((string) $data['name'])])->save();
            }
            $before = $role->permissions->pluck('name')->all();
        }

        // Permissions the actor may not touch stay as they were.
        $kept = array_values(array_diff($before, $grantable));
        $after = array_values(array_unique([...$kept, ...$wanted]));
        sort($before);
        sort($after);

        $role->syncPermissions($after);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if ($this->isCreating() || $before !== $after) {
            Audit::record($this->isCreating() ? 'access.role_created' : 'access.role_updated', properties: ['role' => $role->name], changes: [
                'old' => ['permissions' => $before],
                'attributes' => ['permissions' => $after],
            ]);
        }

        return $role;
    }

    protected function viewData(): array
    {
        $registry = app(PermissionRegistry::class);

        return parent::viewData() + [
            'permissionGroups' => $registry->groups(),
            'grantable' => RoleGuard::grantable($this->actor(), $registry->names()),
        ];
    }

    private function role(): ?Role
    {
        return $this->recordId === null ? null : $this->findRole($this->recordId);
    }

    private function findRole(string|int|null $id): Role
    {
        /** @var class-string<Role> $class */
        $class = app(PermissionRegistrar::class)->getRoleClass();

        return $class::query()->findOrFail($id);
    }

    private function actor(): ?Model
    {
        $user = auth()->user();

        return $user instanceof Model ? $user : null;
    }
}
