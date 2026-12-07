<?php

declare(strict_types=1);

namespace App\Desa\Profil\Livewire;

use App\Desa\Profil\Models\Wilayah;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WilayahTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.wilayah';
    }

    protected function drawer(): string
    {
        return 'desa-wilayah-form';
    }

    protected function query(): Builder
    {
        return Wilayah::query()->with('parent.parent');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByRaw("case tingkat when 'dusun' then 1 when 'rw' then 2 else 3 end")->orderBy('urutan')->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.wilayah.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->format(fn ($v, Model $w) => $w instanceof Wilayah ? $w->path() : (string) $v),
            Column::make('tingkat')->label($t('tingkat'))->badge(['dusun' => 'primary', 'rw' => 'info', 'rt' => 'gray'])
                ->format(fn ($v) => [$t('tingkat_'.$v)]),
            Column::make('ketua')->label($t('ketua'))->searchable()->priority(2),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('desa::desa.wilayah.'.$k);

        return [
            Filter::select('tingkat')->label($t('tingkat'))->options(collect(array_keys(Wilayah::INDUK))->mapWithKeys(fn ($v) => [$v => $t('tingkat_'.$v)])->all()),
        ];
    }
}
