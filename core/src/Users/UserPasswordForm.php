<?php

declare(strict_types=1);

namespace Digitalku\Core\Users;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Devices;
use Digitalku\Core\Auth\Notifications\AccountChangedByAdmin;
use Digitalku\Core\Auth\PasswordRules;
use Digitalku\Core\Auth\Users;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/** Admin sets a new password for another user. */
class UserPasswordForm extends DrawerForm
{
    #[Locked]
    public string $userName = '';

    protected function drawerName(): string
    {
        return 'user-password-form';
    }

    protected function drawerSize(): string
    {
        return 'sm';
    }

    protected function title(): ?string
    {
        return __('dk::users.password.title', ['name' => $this->userName]);
    }

    protected function schema(): array
    {
        return [
            Field::password('password')->label(__('dk::users.form.password'))->required()->rules([PasswordRules::make(), 'confirmed']),
            Field::password('password_confirmation')->label(__('dk::users.form.password_confirmation'))->required(),
            Field::toggle('logout_sessions')->label(__('dk::users.password.logout_sessions'))->default(true),
            Field::toggle('force_change')->label(__('dk::auth.change_password.force'))->default(true),
        ];
    }

    protected function load(string|int $id): array
    {
        $user = $this->target($id);
        $this->userName = (string) $user->getAttribute('name');

        return [];
    }

    protected function isCreating(): bool
    {
        return false;
    }

    protected function savedMessage(): string
    {
        return __('dk::users.password.saved');
    }

    protected function save(array $data): mixed
    {
        $user = $this->target($this->recordId);

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
            'password_change_required' => (bool) ($data['force_change'] ?? false),
        ])->save();

        Audit::record('user.password_set', subject: $user);
        if (method_exists($user, 'notify')) {
            $user->notify(new AccountChangedByAdmin('password_set', (string) auth()->user()?->getAttribute('name')));
        }

        if ($data['logout_sessions'] ?? false) {
            app(Devices::class)->logoutOthers($user, null);
        }

        return $user;
    }

    private function target(string|int|null $id): Model
    {
        Gate::authorize('core.users.update');
        $user = Users::model()::query()->findOrFail($id);
        $actor = auth()->user();
        abort_unless($actor instanceof Model && ! $actor->is($user) && UserGuard::canManage($actor, $user), 403);

        return $user;
    }
}
