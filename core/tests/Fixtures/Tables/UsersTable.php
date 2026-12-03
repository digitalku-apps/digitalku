<?php

namespace Digitalku\Core\Tests\Fixtures\Tables;

use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\BulkAction;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UsersTable extends DataTable
{
    public static bool $fourthAction = false;

    public static ?int $hiddenId = null;

    protected function query(): Builder
    {
        return User::query();
    }

    protected function scope(Builder $query): Builder
    {
        return static::$hiddenId ? $query->whereKeyNot(static::$hiddenId) : $query;
    }

    protected function exportable(): bool|string
    {
        return true;
    }

    protected function columns(): array
    {
        return [
            Column::make('name')->label(['id' => 'Nama', 'en' => 'Name'])->searchable()->sortable(),
            Column::make('username')->searchable()->sortable()->priority(2),
            Column::make('roles.name')->label('Peran')->badge(['admin' => 'primary'])->searchable(),
            Column::make('is_active')->label('Aktif')->boolean(),
            Column::make('email')->hidden()->priority(3),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::toggle('is_active')->label('Aktif'),
            Filter::select('roles.name')->label('Peran')->options(['admin' => 'Admin', 'user' => 'User'])->advanced(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('profile')->icon('eye')->url(fn (User $u) => '/users/'.$u->id),
            Action::drawer('edit', 'user-form')->can('core.users.update'),
            Action::make('deactivate')->confirm('Nonaktifkan?')->danger()
                ->handle(fn (User $u) => $u->forceFill(['is_active' => false])->save()),
            ...(self::$fourthAction ? [Action::make('reset')->label('Reset sandi')->icon('key-round')->handle(fn () => null)] : []),
        ];
    }

    protected function bulkActions(): array
    {
        return [
            BulkAction::make('activate')->label('Aktifkan')->confirm()
                ->handle(fn (Collection $users) => $users->each->forceFill(['is_active' => true])->each->save()),
        ];
    }
}
