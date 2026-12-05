<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Brand;
use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use App\Shop\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class ProdukTable extends MasterTable
{
    protected function permission(): string
    {
        return 'shop.produk';
    }

    protected function drawer(): string
    {
        return 'shop-produk-form';
    }

    protected function query(): Builder
    {
        return Product::query()->with(['variants', 'brand', 'categories']);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->latest('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.produk.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->html(function (Model $p): HtmlString {
                if (! $p instanceof Product) {
                    return new HtmlString('');
                }
                $img = $p->gambarUrl();
                $thumb = $img !== null
                    ? '<img src="'.e($img).'" alt="" class="size-10 rounded object-cover">'
                    : '<span class="size-10 rounded bg-gray-100 dark:bg-gray-800"></span>';

                return new HtmlString('<a href="'.e(route('dk.shop.admin.produk.show', $p->id)).'" class="flex items-center gap-3 hover:underline" data-shop-produk-link>'
                    .$thumb.'<span><span class="font-medium">'.e($p->nama()).'</span><br><span class="text-xs text-gray-500">'
                    .e($p->variants->pluck('sku')->take(2)->implode(', ').($p->variants->count() > 2 ? ', …' : '')).'</span></span></a>');
            }),
            Column::make('tipe')->label($t('tipe'))->format(fn ($v) => __('shop::shop.produk.tipe_'.$v))->priority(3),
            Column::make('harga')->label($t('harga'))->alignEnd()->format(fn ($v, Model $p) => $p instanceof Product ? $p->hargaLabel() : ''),
            Column::make('stok')->label($t('stok'))->alignEnd()->format(fn ($v, Model $p) => $p instanceof Product ? ($p->stokTotal() ?? '∞') : '')->priority(2),
            Column::make('kategori')->label($t('kategori'))->format(fn ($v, Model $p) => ! $p instanceof Product ? '' : $p->categories->map(fn (Category $c) => $c->getTranslation('nama', app()->getLocale()))->implode(', '))->priority(4),
            Column::make('status')->label($t('status'))
                ->badge([$t('status_draf') => 'gray', $t('status_terbit') => 'success', $t('status_arsip') => 'warning'])
                ->format(fn ($v) => [$t('status_'.$v)]),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('shop::shop.produk.'.$k);

        return [
            Filter::select('status')->label($t('status'))->options(collect(Product::STATUS)->mapWithKeys(fn ($s) => [$s => __('shop::shop.produk.status_'.$s)])->all()),
            Filter::select('tipe')->label($t('tipe'))->options(collect(Product::TIPE)->mapWithKeys(fn ($s) => [$s => __('shop::shop.produk.tipe_'.$s)])->all()),
            Filter::select('kategori')->label($t('kategori'))->options(fn () => Category::options())
                ->query(fn (Builder $q, $v) => $q->whereHas('categories', fn ($c) => $c->whereKey((int) $v))),
            Filter::select('brand_id')->label($t('merek'))->options(fn () => Brand::options())->advanced(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('open')->label(__('shop::shop.produk.open'))->icon('square-arrow-out-up-right')
                ->url(fn (Model $p) => route('dk.shop.admin.produk.show', $p->getKey())),
            ...parent::actions(),
        ];
    }
}
