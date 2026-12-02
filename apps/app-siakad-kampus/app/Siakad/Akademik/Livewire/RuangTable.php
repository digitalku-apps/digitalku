<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class RuangTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.ruang';
    }

    protected function drawer(): string
    {
        return 'siakad-ruang-form';
    }

    protected function query(): Builder
    {
        return Ruang::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('kode');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.ruang.'.$k);

        return [
            Column::make('kode')->label($t('kode'))->searchable()->sortable(),
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('gedung')->label($t('gedung'))->searchable()->priority(2),
            Column::make('kapasitas')->label($t('kapasitas'))->alignEnd()->sortable(),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }
}
