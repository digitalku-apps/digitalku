<?php

declare(strict_types=1);

namespace App\Shop\Stok\Livewire;

use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Variant;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Stock per variant, with low/out-of-stock filters and the stock drawer. */
class StokTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('shop.stok.view') ?? false, 403);
        parent::mount();
    }

    protected function exportable(): bool|string
    {
        return 'shop.stok.export';
    }

    protected function query(): Builder
    {
        return Variant::query()->with(['product', 'values'])->whereHas('product');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('stok')->orderBy('sku');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.stok.'.$k);

        return [
            Column::make('sku')->label(__('shop::shop.produk.sku'))->searchable()->sortable(),
            Column::make('barcode')->label(__('shop::shop.varian.barcode'))->searchable()->priority(4),
            Column::make('produk')->label(__('shop::shop.produk.nama'))->format(fn ($v, Model $r) => $r instanceof Variant ? $r->fullName() : ''),
            Column::make('stok')->label($t('stok'))->alignEnd()->sortable()->format(fn ($v, Model $r) => $r instanceof Variant && $r->kelola_stok ? $r->stok : '∞'),
            Column::make('status_stok')->label($t('status'))
                ->badge([$t('status_habis') => 'danger', $t('status_menipis') => 'warning', $t('status_aman') => 'success', $t('status_tidak_dikelola') => 'gray'])
                ->format(fn ($v, Model $r) => $r instanceof Variant ? [(string) $t('status_'.self::status($r))] : []),
        ];
    }

    public static function status(Variant $variant): string
    {
        return match (true) {
            ! $variant->kelola_stok => 'tidak_dikelola',
            $variant->stok <= 0 => 'habis',
            $variant->menipis() => 'menipis',
            default => 'aman',
        };
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('shop::shop.stok.'.$k);
        $min = (int) setting('toko.stok.menipis', 5);

        return [
            Filter::select('kondisi')->label($t('status'))->options(['habis' => $t('status_habis'), 'menipis' => $t('status_menipis'), 'aman' => $t('status_aman')])
                ->query(fn (Builder $q, $v) => match ($v) {
                    'habis' => $q->where('kelola_stok', true)->where('stok', '<=', 0),
                    'menipis' => $q->where('kelola_stok', true)->where('stok', '>', 0)->where('stok', '<=', $min),
                    default => $q->where(fn ($w) => $w->where('kelola_stok', false)->orWhere('stok', '>', $min)),
                }),
            Filter::select('kategori')->label(__('shop::shop.produk.kategori'))->options(fn () => Category::options())
                ->query(fn (Builder $q, $v) => $q->whereHas('product.categories', fn ($c) => $c->whereKey((int) $v))),
            Filter::toggle('aktif')->label(__('shop::shop.aktif')),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('stok', 'shop-stok-form')->label(__('shop::shop.stok.ubah'))->icon('package-plus')->can('shop.stok.update'),
            Action::make('produk')->label(__('shop::shop.produk.open'))->icon('square-arrow-out-up-right')->can('shop.produk.view')
                ->url(fn (Model $v) => $v instanceof Variant ? route('dk.shop.admin.produk.show', $v->product_id) : null),
        ];
    }
}
