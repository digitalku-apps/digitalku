<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\KategoriPotensi;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

/** Potential categories; managed with the potential permissions. */
class KategoriPotensiTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.potensi';
    }

    protected function drawer(): string
    {
        return 'desa-potensi-kategori-form';
    }

    protected function query(): Builder
    {
        return KategoriPotensi::query()->withCount('potensi');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.potensi-kategori.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('potensi_count')->label($t('jumlah'))->alignEnd()->priority(2),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
        ];
    }
}
