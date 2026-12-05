<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Category;
use App\Shop\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KategoriTable extends MasterTable
{
    protected function permission(): string
    {
        return 'shop.kategori';
    }

    protected function drawer(): string
    {
        return 'shop-kategori-form';
    }

    protected function query(): Builder
    {
        return Category::query()->with('parent.parent')->withCount('products');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.kategori.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->format(fn ($v, Model $c) => $c instanceof Category ? $c->path() : ''),
            Column::make('slug')->label($t('slug'))->searchable()->priority(3),
            Column::make('products_count')->label($t('jumlah_produk'))->alignEnd()->priority(2),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
            Column::make('aktif')->label(__('shop::shop.aktif'))->boolean(),
        ];
    }
}
