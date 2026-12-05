<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Brand;
use App\Shop\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class MerekTable extends MasterTable
{
    protected function permission(): string
    {
        return 'shop.merek';
    }

    protected function drawer(): string
    {
        return 'shop-merek-form';
    }

    protected function query(): Builder
    {
        return Brand::query()->withCount('products');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.merek.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('slug')->label($t('slug'))->searchable()->priority(3),
            Column::make('products_count')->label($t('jumlah_produk'))->alignEnd()->priority(2),
        ];
    }
}
