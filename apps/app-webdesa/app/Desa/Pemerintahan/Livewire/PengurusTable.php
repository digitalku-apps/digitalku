<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Livewire;

use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Pengurus;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;

/** Board members of the institutions; managed with the institutions' permissions. */
class PengurusTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.lembaga';
    }

    protected function drawer(): string
    {
        return 'desa-pengurus-form';
    }

    protected function query(): Builder
    {
        return Pengurus::query()->with('lembaga');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('lembaga_id')->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.pengurus.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('jabatan')->label($t('jabatan'))->searchable(),
            Column::make('lembaga.nama')->label($t('lembaga')),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        return [Filter::select('lembaga_id')->label(__('desa::desa.pengurus.lembaga'))->options(fn () => Lembaga::options())];
    }
}
