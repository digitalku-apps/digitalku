<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProdiTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.prodi';
    }

    protected function drawer(): string
    {
        return 'siakad-prodi-form';
    }

    protected function query(): Builder
    {
        return Prodi::query()->with('fakultas');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('kode');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.prodi.'.$k);

        return [
            Column::make('kode')->label($t('kode'))->searchable()->sortable(),
            Column::make('nama')->label($t('nama'))->searchable()
                ->format(fn ($v, Model $r) => $r instanceof Prodi ? $r->label() : ''),
            Column::make('fakultas_id')->label($t('fakultas'))->priority(2)
                ->format(fn ($v, Model $r) => $r instanceof Prodi ? (string) $r->fakultas?->getTranslation('nama', app()->getLocale()) : ''),
            Column::make('akreditasi')->label($t('akreditasi'))->priority(2),
            Column::make('akreditasi_berlaku')->label($t('akreditasi_berlaku'))->date()->priority(3)->hidden(),
            Column::make('sks_lulus')->label($t('sks_lulus'))->alignEnd()->priority(3)->hidden(),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('fakultas_id')->label(__('siakad::siakad.prodi.fakultas'))->options(fn () => Fakultas::options()),
            Filter::select('jenjang')->label(__('siakad::siakad.prodi.jenjang'))->options(array_combine(Prodi::JENJANG, Prodi::JENJANG)),
        ];
    }
}
