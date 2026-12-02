<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MataKuliahTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.matakuliah';
    }

    protected function drawer(): string
    {
        return 'siakad-matakuliah-form';
    }

    protected function query(): Builder
    {
        return MataKuliah::query()->with('prodi');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('kode');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.matakuliah.'.$k);

        return [
            Column::make('kode')->label($t('kode'))->searchable()->sortable(),
            Column::make('nama')->label($t('nama'))->searchable()
                ->format(fn ($v, Model $r) => $r instanceof MataKuliah ? $r->getTranslation('nama', app()->getLocale()) : ''),
            Column::make('sks')->label('SKS')->alignEnd()->sortable(),
            Column::make('jenis')->label($t('jenis'))->priority(2)->format(fn ($v) => __('siakad::siakad.matakuliah.jenis_list.'.$v)),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->priority(2)
                ->format(fn ($v, Model $r) => $r instanceof MataKuliah ? (string) $r->prodi?->label() : ''),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.matakuliah.'.$k);

        return [
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('jenis')->label($t('jenis'))->options(collect(MataKuliah::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_list.'.$j)])->all()),
        ];
    }
}
