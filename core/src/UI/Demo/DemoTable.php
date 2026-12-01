<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Demo;

use Digitalku\Core\Auth\Users;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\BulkAction;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;

/** Showcase on /admin/dev/ui (local only): the users table, read-only actions. */
class DemoTable extends DataTable
{
    protected function query(): Builder
    {
        return Users::model()::query();
    }

    protected function columns(): array
    {
        return [
            Column::make('name')->label('Nama')->searchable()->sortable(),
            Column::make('username')->searchable()->sortable()->priority(2),
            Column::make('email')->searchable()->priority(3),
            Column::make('roles.name')->label('Peran')->badge(['super-admin' => 'danger', 'admin' => 'primary']),
            Column::make('is_active')->label('Aktif')->boolean(),
            Column::make('last_login_at')->label('Login terakhir')->dateTime()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::toggle('is_active')->label('Aktif'),
            Filter::text('email')->label('Email')->advanced(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('edit', 'demo-form')->label('Ubah'),
            Action::make('ping')->label('Tes aksi')->icon('bell')->confirm('Jalankan aksi demo?')
                ->handle(fn () => $this->dispatch('dk-toast', message: 'Aksi demo dijalankan')),
        ];
    }

    protected function bulkActions(): array
    {
        return [
            BulkAction::make('ping')->label('Tes massal')->confirm()
                ->handle(fn ($rows) => $this->dispatch('dk-toast', message: $rows->count().' baris diproses')),
        ];
    }
}
