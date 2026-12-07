<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\Produk;
use App\Desa\Potensi\Models\Umkm;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Products of the local businesses; managed with the UMKM permissions. */
class ProdukTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.umkm';
    }

    protected function drawer(): string
    {
        return 'desa-produk-form';
    }

    protected function query(): Builder
    {
        return Produk::query()->with('umkm');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('umkm_id')->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.produk.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('umkm.nama')->label($t('umkm')),
            Column::make('harga')->label($t('harga'))->alignEnd()->sortable()->format(fn ($v, Model $p) => $p instanceof Produk ? $p->hargaLabel() : null),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        return [Filter::select('umkm_id')->label(__('desa::desa.produk.umkm'))->options(fn () => Umkm::options())];
    }
}
