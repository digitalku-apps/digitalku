<?php

declare(strict_types=1);

namespace Digitalku\Core\Users;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Auth\Impersonation;
use Digitalku\Core\Auth\Notifications\AccountChangedByAdmin;
use Digitalku\Core\Auth\PasswordConfirmation;
use Digitalku\Core\Auth\Users;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\BulkAction;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Spatie\Permission\Models\Role;

class UsersTable extends DataTable
{
    protected function query(): Builder
    {
        return Users::model()::query();
    }

    protected function tableKey(): string
    {
        return 'core.users';
    }

    protected function exportable(): bool|string
    {
        return 'core.users.export';
    }

    protected function exportTitle(): string
    {
        return __('dk::menu.users');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('dk::users.columns.'.$k);
        $registry = app(PermissionRegistry::class);

        return [
            Column::make('name')->label($t('name'))->searchable()->sortable()->notToggleable()
                ->html(fn (Model $u) => new HtmlString(view('dk::admin.users.name-cell', ['user' => $u])->render()))
                ->exportUsing(fn ($name) => $name),
            Column::make('username')->label($t('username'))->searchable()->sortable()->priority(2),
            Column::make('email')->label($t('email'))->searchable()->priority(3),
            Column::make('roles.name')->label($t('roles'))->badge([$registry->roleLabel(PermissionRegistry::SUPER_ADMIN) => 'danger', $registry->roleLabel(PermissionRegistry::ADMIN) => 'primary'])
                ->format(fn ($names) => array_map(fn ($n) => $registry->roleLabel((string) $n), (array) $names)),
            Column::make('is_active')->label($t('active'))->boolean(),
            Column::make('two_factor_confirmed_at')->label($t('two_factor'))->boolean()->priority(2)
                ->format(fn ($value) => $value !== null),
            Column::make('last_login_at')->label($t('last_login'))->dateTime()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $registry = app(PermissionRegistry::class);

        return [
            Filter::select('roles.name')->label(__('dk::users.columns.roles'))
                ->options(fn () => Role::query()->orderBy('id')->pluck('name')->mapWithKeys(fn ($n) => [$n => $registry->roleLabel($n)])->all()),
            Filter::toggle('is_active')->label(__('dk::users.columns.active')),
            Filter::toggle('two_factor')->label(__('dk::users.columns.two_factor'))->advanced()
                ->query(fn (Builder $q, string $v) => $v === '1' ? $q->whereNotNull('two_factor_confirmed_at') : $q->whereNull('two_factor_confirmed_at')),
        ];
    }

    protected function actions(): array
    {
        $actor = $this->actor();
        $t = fn (string $k) => __('dk::users.actions.'.$k);

        return [
            Action::drawer('edit', 'user-form')->label($t('edit'))->icon('pencil')->can('core.users.update')
                ->visible(fn (Model $u) => UserGuard::canManage($actor, $u)),
            Action::drawer('password', 'user-password-form')->label($t('password'))->icon('key-round')->can('core.users.update')
                ->visible(fn (Model $u) => UserGuard::canManage($actor, $u) && ! $u->is($actor)),
            Action::make('reset_2fa')->label($t('reset_2fa'))->icon('shield-off')->danger()->confirm($t('reset_2fa_confirm'))
                ->can('core.users.update')
                ->visible(fn (Model $u) => $u->getAttribute('two_factor_confirmed_at') !== null && ! $u->is($actor) && UserGuard::canResetTwoFactor($actor, $u))
                ->handle(fn (Model $u) => $this->resetTwoFactor($u)),
            Action::make('deactivate')->label($t('deactivate'))->icon('user-x')->danger()->confirm($t('deactivate_confirm'))
                ->can('core.users.update')
                ->visible(fn (Model $u) => (bool) $u->getAttribute('is_active') && UserGuard::canDeactivate($actor, $u))
                ->handle(fn (Model $u) => $this->setActive(collect([$u]), false)),
            Action::make('activate')->label($t('activate'))->icon('user-check')->can('core.users.update')
                ->visible(fn (Model $u) => ! $u->getAttribute('is_active') && UserGuard::canManage($actor, $u))
                ->handle(fn (Model $u) => $this->setActive(collect([$u]), true)),
            Action::make('impersonate')->label($t('impersonate'))->icon('log-in')->confirm($t('impersonate_confirm'))
                ->can('core.users.impersonate')
                ->visible(fn (Model $u) => Impersonation::canImpersonate($actor, $u))
                ->handle(fn (Model $u) => $this->impersonate($u)),
            Action::make('delete')->label($t('delete'))->icon('trash-2')->danger()->confirm($t('delete_confirm'))
                ->can('core.users.delete')
                ->visible(fn (Model $u) => UserGuard::canDeactivate($actor, $u))
                ->handle(fn (Model $u) => $this->delete($u)),
        ];
    }

    protected function bulkActions(): array
    {
        $t = fn (string $k) => __('dk::users.actions.'.$k);

        return [
            BulkAction::make('activate')->label($t('activate'))->icon('user-check')->can('core.users.update')
                ->handle(fn (Collection $users) => $this->setActive($users, true)),
            BulkAction::make('deactivate')->label($t('deactivate'))->icon('user-x')->danger()->confirm($t('deactivate_confirm'))
                ->can('core.users.update')->handle(fn (Collection $users) => $this->setActive($users, false)),
        ];
    }

    /** @param  Collection<int, Model>  $users */
    private function setActive(Collection $users, bool $active): void
    {
        $actor = $this->actor();
        $done = 0;

        foreach ($users as $user) {
            $allowed = $active ? UserGuard::canManage($actor, $user) : UserGuard::canDeactivate($actor, $user);
            if ($allowed) {
                $user->forceFill(['is_active' => $active])->save();
                $done++;
            }
        }

        $skipped = $users->count() - $done;
        $message = __($active ? 'dk::users.messages.activated' : 'dk::users.messages.deactivated', ['count' => $done])
            .($skipped > 0 ? ' '.__('dk::users.messages.skipped', ['count' => $skipped]) : '');
        $this->dispatch('dk-toast', message: $message, type: $skipped > 0 ? 'warning' : 'success');
    }

    private function resetTwoFactor(Model $user): mixed
    {
        abort_unless(! $user->is($this->actor()) && UserGuard::canResetTwoFactor($this->actor(), $user), 403);

        if (! PasswordConfirmation::isRecent()) {
            return $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.users.index')));
        }

        if (method_exists($user, 'resetTwoFactor')) {
            $user->resetTwoFactor();
        }
        if (method_exists($user, 'notify')) {
            $user->notify(new AccountChangedByAdmin('two_factor_reset', (string) $this->actor()?->getAttribute('name')));
        }
        $this->dispatch('dk-toast', message: __('dk::users.messages.two_factor_reset'));

        return null;
    }

    private function impersonate(Model $user): mixed
    {
        $actor = $this->actor();
        abort_unless($actor !== null && $user instanceof Authenticatable && Impersonation::canImpersonate($actor, $user), 403);

        if (! PasswordConfirmation::isRecent()) {
            return $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.users.index')));
        }

        Impersonation::start($actor, $user);
        session()->flash('dk.toast', ['message' => __('dk::impersonate.started', ['name' => (string) $user->getAttribute('name')]), 'type' => 'success']);

        return $this->redirect(route('dk.admin.dashboard'));
    }

    private function delete(Model $user): void
    {
        abort_unless(UserGuard::canDeactivate($this->actor(), $user), 403);
        $user->delete();
        $this->dispatch('dk-toast', message: __('dk::users.messages.deleted'));
    }

    private function actor(): ?Model
    {
        $user = auth()->user();

        return $user instanceof Model ? $user : null;
    }
}
