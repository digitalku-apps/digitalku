<?php

declare(strict_types=1);

namespace App\Shop\Promo\Livewire;

use App\Shop\Promo\Models\Coupon;
use App\Shop\Support\MasterTable;
use App\Shop\Support\Rupiah;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KuponTable extends MasterTable
{
    protected function permission(): string
    {
        return 'shop.kupon';
    }

    protected function drawer(): string
    {
        return 'shop-kupon-form';
    }

    protected function query(): Builder
    {
        return Coupon::query()->withCount('usages');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shop::shop.kupon.'.$k);
        $status = fn (Model $c): string => match (true) {
            ! $c->getAttribute('aktif') => $t('status_nonaktif'),
            $c->getAttribute('selesai_at')?->isPast() ?? false => $t('status_berakhir'),
            $c->getAttribute('mulai_at')?->isFuture() ?? false => $t('status_terjadwal'),
            default => $t('status_aktif'),
        };

        return [
            Column::make('kode')->label($t('kode'))->searchable()->sortable(),
            Column::make('jenis')->label($t('nilai'))->format(fn ($v, Model $c) => $c instanceof Coupon ? $c->nilaiLabel() : ''),
            Column::make('min_belanja')->label($t('min_belanja'))->alignEnd()->format(fn ($v) => (int) $v > 0 ? Rupiah::format((int) $v) : '—')->priority(3),
            Column::make('usages_count')->label($t('dipakai'))->alignEnd()
                ->format(fn ($v, Model $c) => $v.($c->getAttribute('batas_total') !== null ? ' / '.$c->getAttribute('batas_total') : ''))->priority(2),
            Column::make('selesai_at')->label($t('berlaku_sampai'))->dateTime()->sortable()->priority(3),
            Column::make('aktif')->label($t('status'))
                ->badge([$t('status_aktif') => 'success', $t('status_terjadwal') => 'info', $t('status_berakhir') => 'gray', $t('status_nonaktif') => 'gray'])
                ->format(fn ($v, Model $c) => [$status($c)]),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('shop::shop.kupon.'.$k);

        return [
            Filter::select('jenis')->label($t('jenis'))->options(collect(Coupon::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all())
                ->query(fn (Builder $q, $v) => $q->where('jenis', $v)),
            Filter::select('aktif')->label($t('status'))->options(['1' => $t('status_aktif'), '0' => $t('status_nonaktif')])
                ->query(fn (Builder $q, $v) => $q->where('aktif', $v === '1')),
        ];
    }
}
