<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\KategoriPotensi;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;

class PotensiTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.potensi';
    }

    protected function drawer(): string
    {
        return 'desa-potensi-form';
    }

    protected function query(): Builder
    {
        return Potensi::query()->with('kategori');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.potensi.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('kategori.nama')->label($t('kategori')),
            Column::make('lokasi')->label($t('lokasi'))->searchable()->priority(3),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('kategori_id')->label(__('desa::desa.potensi.kategori'))->options(fn () => KategoriPotensi::options()),
            Filter::toggle('aktif')->label(__('desa::desa.aktif')),
        ];
    }
}
