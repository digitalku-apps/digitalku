<?php

declare(strict_types=1);

namespace Digitalku\Core\Access\Roles;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Impersonation;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesTable extends DataTable
{
    protected function query(): Builder
    {
        /** @var class-string<Role> $class */
        $class = app(PermissionRegistrar::class)->getRoleClass();

        return $class::query()->withCount(['users', 'permissions']);
    }

    protected function tableKey(): string
    {
        return 'core.roles';
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('dk::roles.columns.'.$k);
        $registry = app(PermissionRegistry::class);

        return [
            Column::make('name')->label($t('name'))->searchable()->notToggleable()
                ->format(fn ($name) => $registry->roleLabel((string) $name)),
            Column::make('type')->label($t('type'))->badge([__('dk::roles.type.system') => 'primary', __('dk::roles.type.custom') => 'gray'])
                ->format(fn ($v, Model $role) => [__($registry->isSystemRole((string) $role->getAttribute('name')) ? 'dk::roles.type.system' : 'dk::roles.type.custom')]),
            Column::make('users_count')->label($t('users'))->alignEnd()
                ->html(fn (Model $role) => new HtmlString('<a class="text-primary-600 hover:underline" href="'.e(route('dk.admin.users.index', ['f' => ['roles.name' => $role->getAttribute('name')]])).'">'.(int) $role->getAttribute('users_count').'</a>')),
            Column::make('permissions_count')->label($t('permissions'))->alignEnd()
                ->format(fn ($count, Model $role) => $role->getAttribute('name') === PermissionRegistry::SUPER_ADMIN ? __('dk::roles.all') : (string) $count),
        ];
    }

    protected function actions(): array
    {
        $actor = $this->actor();
        $t = fn (string $k) => __('dk::roles.actions.'.$k);

        return [
            Action::drawer('edit', 'role-form')->label($t('edit'))->icon('pencil')->can('core.roles.update')
                ->visible(fn (Model $r) => $r instanceof Role && RoleGuard::canEdit($actor, $r)),
            Action::make('delete')->label($t('delete'))->icon('trash-2')->danger()->confirm(__('dk::roles.delete_confirm'))
                ->can('core.roles.delete')
                ->visible(fn (Model $r) => $r instanceof Role && RoleGuard::canDelete($actor, $r))
                ->handle(fn (Model $r) => $this->delete($r)),
        ];
    }

    private function delete(Model $role): void
    {
        abort_if(Impersonation::active(), 403);
        abort_unless($role instanceof Role && RoleGuard::canDelete($this->actor(), $role), 403);
        $name = $role->name;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Audit::record('access.role_deleted', properties: ['role' => $name]);
        $this->dispatch('dk-toast', message: __('dk::roles.messages.deleted'));
    }

    private function actor(): ?Model
    {
        $user = auth()->user();

        return $user instanceof Model ? $user : null;
    }
}
