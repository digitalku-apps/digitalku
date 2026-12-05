<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Livewire;

use App\Shop\Pesanan\Models\Order;
use App\Shop\Support\Rupiah;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/** Orders (admin): newest first, filter by status / payment / channel. */
class PesananTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('shop.pesanan.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Order::query()->withCount(['proofs as bukti_menunggu' => fn ($q) => $q->where('status', 'menunggu')]);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->latest('id');
    }

    protected function exportable(): bool|string
    {
        return 'shop.pesanan.export';
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.pesanan.'.$k);
        $warna = collect(Order::WARNA)->mapWithKeys(fn ($c, $s) => [__('shop::shop.pesanan.status.'.$s) => $c])->all();

        return [
            Column::make('nomor')->label($t('nomor'))->searchable()->sortable()->html(fn (Model $o) => $o instanceof Order
                ? new HtmlString('<a href="'.e($o->adminUrl()).'" class="font-medium hover:underline" data-shop-pesanan-link>'.e($o->nomor).'</a>'
                    .((int) $o->getAttribute('bukti_menunggu') > 0 ? ' <span class="ms-1 rounded bg-warning-100 px-1.5 text-xs text-warning-800" data-bukti-menunggu>'.e($t('ada_bukti')).'</span>' : ''))
                : new HtmlString('')),
            Column::make('created_at')->label($t('tanggal'))->dateTime()->sortable()->priority(2),
            Column::make('nama')->label($t('pembeli'))->searchable(),
            Column::make('email')->label(__('shop::shop.akun.field.email'))->searchable()->priority(4),
            Column::make('total')->label(__('shop::shop.checkout.total'))->alignEnd()->sortable()->format(fn ($v) => Rupiah::format((int) $v)),
            Column::make('metode_bayar')->label(__('shop::shop.checkout.pembayaran'))->format(fn ($v) => __('shop::shop.checkout.metode.'.$v))->priority(3),
            Column::make('status')->label($t('status_kolom'))->badge($warna)->format(fn ($v) => [__('shop::shop.pesanan.status.'.$v)]),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('shop::shop.pesanan.'.$k);

        return [
            Filter::select('status')->label($t('status_kolom'))->options(collect(Order::STATUS)->mapWithKeys(fn ($s) => [$s => __('shop::shop.pesanan.status.'.$s)])->all()),
            Filter::select('kanal')->label($t('kanal'))->options(['online' => $t('kanal_online'), Order::KASIR => $t('kanal_kasir')]),
            Filter::select('metode_bayar')->label(__('shop::shop.checkout.pembayaran'))->options(collect([Order::TRANSFER, Order::COD, Order::ONLINE, 'tunai', 'qris', 'kartu', Order::CAMPURAN])
                ->mapWithKeys(fn (string $m) => [$m => __('shop::shop.checkout.metode.'.$m)])->all()),
            Filter::toggle('bukti')->label($t('ada_bukti'))->query(fn (Builder $q) => $q->whereHas('proofs', fn ($p) => $p->where('status', 'menunggu'))),
            Filter::date('created_at')->label($t('tanggal'))->advanced(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('open')->label(__('shop::shop.produk.open'))->icon('square-arrow-out-up-right')->url(fn (Model $o) => route('dk.shop.admin.pesanan.show', $o->getKey())),
        ];
    }
}
