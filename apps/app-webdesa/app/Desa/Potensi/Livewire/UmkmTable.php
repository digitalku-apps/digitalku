<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\Umkm;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;

class UmkmTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.umkm';
    }

    protected function drawer(): string
    {
        return 'desa-umkm-form';
    }

    protected function query(): Builder
    {
        return Umkm::query()->withCount('produk');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.umkm.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('pemilik')->label($t('pemilik'))->searchable()->priority(2),
            Column::make('kategori')->label($t('kategori'))->format(fn ($v) => $t('kategori_'.$v)),
            Column::make('produk_count')->label($t('jumlah_produk'))->alignEnd()->priority(2),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('desa::desa.umkm.'.$k);

        return [
            Filter::select('kategori')->label($t('kategori'))->options(collect(Umkm::KATEGORI)->mapWithKeys(fn ($k) => [$k => $t('kategori_'.$k)])->all()),
            Filter::toggle('aktif')->label(__('desa::desa.aktif')),
        ];
    }
}
