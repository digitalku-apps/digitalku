<?php

declare(strict_types=1);

namespace App\Shop\Stok\Livewire;

use App\Shop\Stok\Models\StockMovement;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Stock history (read-only). */
class MutasiTable extends DataTable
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
        return StockMovement::query()->with(['variant.product', 'variant.values', 'user']);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->latest('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.stok.'.$k);
        $badges = collect(StockMovement::JENIS)->mapWithKeys(fn ($j) => [$t('jenis_'.$j) => match ($j) {
            StockMovement::MASUK, StockMovement::AWAL, StockMovement::RETUR, StockMovement::BATAL => 'success',
            StockMovement::KELUAR, StockMovement::PENJUALAN => 'info',
            default => 'warning',
        }])->all();

        return [
            Column::make('created_at')->label($t('waktu'))->date('j M Y H:i')->sortable(),
            Column::make('sku')->label(__('shop::shop.produk.sku'))->format(fn ($v, Model $m) => $m instanceof StockMovement ? $m->variant?->sku : null),
            Column::make('produk')->label(__('shop::shop.produk.nama'))->format(fn ($v, Model $m) => $m instanceof StockMovement ? $m->variant?->fullName() : null)->priority(2),
            Column::make('jenis')->label($t('jenis'))->badge($badges)->format(fn ($v) => [$t('jenis_'.$v)]),
            Column::make('jumlah')->label($t('jumlah'))->alignEnd()->format(fn ($v) => ($v > 0 ? '+' : '').$v),
            Column::make('stok_setelah')->label($t('stok_setelah'))->alignEnd()->priority(3),
            Column::make('catatan')->label($t('catatan'))->searchable()->priority(4),
            Column::make('user')->label($t('oleh'))->format(fn ($v, Model $m) => $m instanceof StockMovement && $m->user !== null ? $m->user->name : '—')->priority(4),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('shop::shop.stok.'.$k);

        return [
            Filter::select('jenis')->label($t('jenis'))->options(collect(StockMovement::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all()),
            Filter::text('sku')->label(__('shop::shop.produk.sku'))->query(fn (Builder $q, $v) => $q->whereHas('variant', fn ($w) => $w->where('sku', 'like', '%'.$v.'%')->orWhere('barcode', $v))),
            Filter::date('created_at')->label($t('tanggal'))->advanced(),
        ];
    }
}
