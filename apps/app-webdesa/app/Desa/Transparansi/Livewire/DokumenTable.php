<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Livewire;

use App\Desa\Support\MasterTable;
use App\Desa\Transparansi\Models\Dokumen;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;

class DokumenTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.dokumen';
    }

    protected function drawer(): string
    {
        return 'desa-dokumen-form';
    }

    protected function query(): Builder
    {
        return Dokumen::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('tanggal_terbit')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.dokumen.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('kategori')->label($t('kategori'))->format(fn ($v) => $t('kategori_'.$v))->priority(2),
            Column::make('nomor')->label($t('nomor'))->searchable()->priority(3),
            Column::make('tahun')->label($t('tahun'))->sortable()->priority(2),
            Column::make('tanggal_terbit')->label($t('tanggal_terbit'))->date()->sortable()->priority(3),
            Column::make('unduhan')->label($t('unduhan'))->alignEnd()->sortable(),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('kategori')->label(__('desa::desa.dokumen.kategori'))->options(Dokumen::kategoriOptions()),
            Filter::toggle('aktif')->label(__('desa::desa.aktif')),
        ];
    }
}
