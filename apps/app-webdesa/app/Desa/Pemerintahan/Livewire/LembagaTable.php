<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Livewire;

use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class LembagaTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.lembaga';
    }

    protected function drawer(): string
    {
        return 'desa-lembaga-form';
    }

    protected function query(): Builder
    {
        return Lembaga::query()->withCount('pengurus');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.lembaga.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('singkatan')->label($t('singkatan'))->searchable()->priority(2),
            Column::make('pengurus_count')->label($t('jumlah_pengurus'))->alignEnd()->priority(2),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }
}
