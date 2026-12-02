<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class KurikulumTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.kurikulum';
    }

    protected function drawer(): string
    {
        return 'siakad-kurikulum-form';
    }

    protected function query(): Builder
    {
        return Kurikulum::query()->with('prodi')->withCount('mataKuliah')->withSum('mataKuliah as sks_total', 'sks');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('tahun_mulai');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.kurikulum.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))
                ->format(fn ($v, Model $r) => $r instanceof Kurikulum ? (string) $r->prodi?->label() : ''),
            Column::make('tahun_mulai')->label($t('tahun_mulai'))->sortable()->priority(2),
            Column::make('mata_kuliah_count')->label($t('mk_count'))->alignEnd()->notExportable(),
            Column::make('sks_total')->label($t('sks_total'))->alignEnd()->notExportable()->format(fn ($v) => (int) $v),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }

    protected function filters(): array
    {
        return [Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options())];
    }

    protected function actions(): array
    {
        return [
            Action::make('isi')->label(__('siakad::siakad.kurikulum.manage'))->icon('list-checks')
                ->url(fn (Model $r) => route('dk.siakad.admin.kurikulum.show', $r->getKey())),
            ...parent::actions(),
        ];
    }
}
