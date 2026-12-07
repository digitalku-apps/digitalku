<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Livewire;

use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PerangkatTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.perangkat';
    }

    protected function drawer(): string
    {
        return 'desa-perangkat-form';
    }

    protected function query(): Builder
    {
        return Perangkat::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('kepala_desa')->orderBy('urutan')->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.perangkat.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()
                ->format(fn ($v, Model $p) => $p instanceof Perangkat && $p->kepala_desa ? $p->nama.' · '.$t('kepala_desa') : (string) $v),
            Column::make('jabatan')->label($t('jabatan'))->searchable(),
            Column::make('nip')->label($t('nip'))->searchable()->priority(3),
            Column::make('mulai_jabatan')->label($t('mulai_jabatan'))->date()->sortable()->priority(3),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }

    protected function filters(): array
    {
        return [Filter::toggle('aktif')->label(__('desa::desa.aktif'))];
    }
}
