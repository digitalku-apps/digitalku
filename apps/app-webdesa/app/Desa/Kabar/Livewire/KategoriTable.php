<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Models\Kategori;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class KategoriTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.kategori';
    }

    protected function drawer(): string
    {
        return 'desa-kategori-form';
    }

    protected function query(): Builder
    {
        return Kategori::query()->withCount('kabar');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.kategori.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('slug')->label($t('slug'))->searchable()->priority(3),
            Column::make('kabar_count')->label($t('jumlah_kabar'))->alignEnd()->priority(2),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
        ];
    }
}
