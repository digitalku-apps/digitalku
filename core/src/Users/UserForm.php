<?php

declare(strict_types=1);

namespace Digitalku\Core\Users;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\PasswordRules;
use Digitalku\Core\Auth\Users;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Node;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Create / edit a user: identity, status, roles and per-role data scopes. */
class UserForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'user-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'dk::users.form.create' : 'dk::users.form.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('dk::users.columns.'.$k);
        $table = (new (Users::model()))->getTable();

        return [
            Section::make(__('dk::users.form.account'), [
                Grid::make(2, [
                    Field::text('name')->label($t('name'))->required()->rules(['max:100']),
                    Field::text('username')->label($t('username'))->required()->unique($table)
                        ->rules(['min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/'])->help(__('dk::users.form.username_help')),
                    Field::email('email')->label($t('email'))->unique($table)->columnSpan(2),
                    tap(Field::password('password')->label(__('dk::users.form.password'))->requiredOnCreate()
                        ->rules([PasswordRules::make(), 'confirmed']), fn (Field $f) => $this->isCreating() || $f->help(__('dk::users.form.password_keep'))),
                    Field::password('password_confirmation')->label(__('dk::users.form.password_confirmation')),
                ]),
                Field::toggle('is_active')->label($t('active'))->default(true),
            ]),
            Section::make(__('dk::users.form.access'), [
                Field::multiselect('roles')->label($t('roles'))->required()->options(UserGuard::assignableRoles($this->actor())),
                ...$this->scopeFields(),
            ]),
        ];
    }

    /** @return list<Node> one field per role × scope type, shown when the role is picked */
    protected function scopeFields(): array
    {
        $registry = app(ScopeRegistry::class);
        $fields = [];

        foreach (array_keys(UserGuard::assignableRoles($this->actor())) as $role) {
            foreach ($registry->typesForRole($role) as $type) {
                $label = __('dk::users.form.scope', [
                    'role' => app(PermissionRegistry::class)->roleLabel($role),
                    'scope' => $type->getLabel(),
                ]);
                $field = $type->needsIds()
                    ? Field::multiselect(self::scopeKey($role, $type->key))->options(fn () => $type->getOptions())->searchable()
                    : Field::toggle(self::scopeKey($role, $type->key));
                $fields[] = $field->label($label)->help(__('dk::users.form.scope_help'))->visibleWhen('roles', $role);
            }
        }

        return $fields;
    }

    public static function scopeKey(string $role, string $type): string
    {
        return 'scope__'.$role.'__'.$type;
    }

    protected function load(string|int $id): array
    {
        $user = $this->findUser($id);
        abort_unless(UserGuard::canManage($this->actor(), $user), 403);

        $values = $user->only(['name', 'username', 'email', 'is_active']);
        $values['roles'] = method_exists($user, 'getRoleNames') ? $user->getRoleNames()->all() : [];

        foreach (app(DataScopes::class)->assignments($user) as $role => $scopes) {
            foreach ($scopes as $type => $ids) {
                $values[self::scopeKey($role, $type)] = $type === ScopeRegistry::SELF ? true : array_map('strval', $ids);
            }
        }

        return $values;
    }

    protected function save(array $data): mixed
    {
        Gate::authorize($this->isCreating() ? 'core.users.create' : 'core.users.update');

        $actor = $this->actor();
        $roles = array_values(array_intersect(array_map('strval', (array) ($data['roles'] ?? [])), array_keys(UserGuard::assignableRoles($actor))));

        $attributes = [
            'name' => $data['name'],
            'username' => mb_strtolower((string) $data['username']),
            'email' => ($data['email'] ?? '') !== '' ? $data['email'] : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
        if (($data['password'] ?? null) !== null && $data['password'] !== '') {
            $attributes['password'] = $data['password'];
        }

        if ($this->isCreating()) {
            $user = new (Users::model());
        } else {
            $user = $this->findUser($this->recordId);
            abort_unless(UserGuard::canManage($actor, $user), 403);
            $this->guardSelfAndLastSuperAdmin($user, $roles, $attributes['is_active']);
        }

        $user->forceFill($attributes)->save();

        $scopes = app(DataScopes::class);
        $before = ['roles' => $this->roleNames($user), 'scopes' => $scopes->assignments($user)];

        if (method_exists($user, 'syncRoles')) {
            $user->syncRoles($roles);
        }

        $registry = app(ScopeRegistry::class);
        foreach ($roles as $role) {
            $assigned = [];
            foreach ($registry->typesForRole($role) as $type) {
                $value = $data[self::scopeKey($role, $type->key)] ?? null;
                if ($type->needsIds() && is_array($value) && $value !== []) {
                    $assigned[$type->key] = array_values($value);
                } elseif (! $type->needsIds() && $value) {
                    $assigned[$type->key] = [];
                }
            }
            $scopes->set($user, $role, $assigned);
        }
        $scopes->prune($user);

        $after = ['roles' => $this->roleNames($user->refresh()), 'scopes' => $scopes->assignments($user)];
        if ($after != $before) {
            Audit::record('access.roles_changed', subject: $user, changes: ['old' => $before, 'attributes' => $after]);
        }

        return $user;
    }

    /**
     * @param  list<string>  $roles
     */
    private function guardSelfAndLastSuperAdmin(Model $user, array $roles, bool $active): void
    {
        $keepsSuperAdmin = in_array(PermissionRegistry::SUPER_ADMIN, $roles, true);

        if (UserGuard::isLastSuperAdmin($user) && (! $keepsSuperAdmin || ! $active)) {
            throw ValidationException::withMessages(['data.roles' => __('dk::users.messages.last_super_admin')]);
        }

        if ($user->is($this->actor()) && ! $active) {
            throw ValidationException::withMessages(['data.is_active' => __('dk::users.messages.not_self')]);
        }

        // Keep a Super Admin's role when edited by someone who cannot assign it.
        if (UserGuard::isSuperAdmin($user) && ! UserGuard::isSuperAdmin($this->actor())) {
            abort(403);
        }
    }

    /** @return list<string> */
    private function roleNames(Model $user): array
    {
        $names = method_exists($user, 'getRoleNames') ? array_values(array_map('strval', $user->getRoleNames()->all())) : [];
        sort($names);

        return $names;
    }

    private function findUser(string|int|null $id): Model
    {
        return Users::model()::query()->findOrFail($id);
    }

    private function actor(): ?Model
    {
        $user = auth()->user();

        return $user instanceof Model ? $user : null;
    }
}
