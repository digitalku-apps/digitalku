<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Keuangan\Kasir;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Fee rates within the user's program scope. */
class TarifTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.tarif';
    }

    protected function drawer(): string
    {
        return 'siakad-tarif-form';
    }

    protected function query(): Builder
    {
        return Tarif::query()->with('prodi');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('prodi_id')->orderBy('jenis')->orderByDesc('angkatan')->orderBy('kelompok_ukt');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $tarif = fn (Model $r) => $r instanceof Tarif ? $r : null;

        return [
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->format(fn ($v, Model $r) => (string) $tarif($r)?->prodi?->label()),
            Column::make('jenis')->label($t('jenis'))->format(fn ($v) => $t('jenis_'.$v)),
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('angkatan')->label(__('siakad::siakad.mahasiswa.angkatan'))->format(fn ($v) => $v ?: $t('all')),
            Column::make('kelompok_ukt')->label($t('kelompok_ukt'))->format(fn ($v) => $v ?: $t('all')),
            Column::make('nominal')->label($t('nominal'))->alignEnd()->sortable()->format(fn ($v) => Kasir::rupiah($v)),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);

        return [
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('jenis')->label($t('jenis'))->options(collect(Tarif::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all()),
        ];
    }
}
