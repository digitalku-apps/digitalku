<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FakultasTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.fakultas';
    }

    protected function drawer(): string
    {
        return 'siakad-fakultas-form';
    }

    protected function query(): Builder
    {
        return Fakultas::query()->withCount('prodi');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('kode');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.fakultas.'.$k);

        return [
            Column::make('kode')->label($t('kode'))->searchable()->sortable(),
            Column::make('nama')->label($t('nama'))->searchable()
                ->format(fn ($v, Model $r) => $r instanceof Fakultas ? $r->getTranslation('nama', app()->getLocale()) : ''),
            Column::make('singkatan')->label($t('singkatan'))->priority(2),
            Column::make('prodi_count')->label($t('prodi_count'))->alignEnd()->notExportable(),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }
}
