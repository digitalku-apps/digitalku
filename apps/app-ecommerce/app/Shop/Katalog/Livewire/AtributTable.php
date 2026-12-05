<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Attribute;
use App\Shop\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AtributTable extends MasterTable
{
    protected function permission(): string
    {
        return 'shop.atribut';
    }

    protected function drawer(): string
    {
        return 'shop-atribut-form';
    }

    protected function query(): Builder
    {
        return Attribute::query()->with('values');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.atribut.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('kode')->label($t('kode'))->searchable()->priority(3),
            Column::make('nilai')->label($t('nilai'))->format(fn ($v, Model $a) => $a instanceof Attribute ? $a->values->pluck('nilai')->implode(', ') : ''),
            Column::make('urutan')->label(__('shop::shop.kategori.urutan'))->alignEnd()->sortable()->priority(3),
        ];
    }
}
