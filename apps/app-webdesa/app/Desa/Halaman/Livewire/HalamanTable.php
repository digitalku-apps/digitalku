<?php

declare(strict_types=1);

namespace App\Desa\Halaman\Livewire;

use App\Desa\Halaman\Models\Halaman;
use App\Desa\Support\MasterTable;
use App\Desa\Support\Url;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HalamanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.halaman';
    }

    protected function drawer(): string
    {
        return 'desa-halaman-form';
    }

    protected function query(): Builder
    {
        return Halaman::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('judul');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.halaman.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable()->sortable(),
            Column::make('slug')->label($t('slug'))->searchable()->priority(3),
            Column::make('urutan')->label($t('urutan'))->sortable()->priority(3),
            Column::make('tampil_menu')->label($t('tampil_menu'))->boolean()->priority(2),
            Column::make('terbit')->label($t('terbit'))->boolean(),
            Column::make('updated_at')->label($t('diperbarui'))->date()->sortable()->priority(3),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('lihat')->label(__('desa::desa.halaman.lihat'))->icon('external-link')
                ->visible(fn (Model $r) => $r instanceof Halaman && $r->terbit)->url(fn (Model $r) => Url::to('halaman', ['slug' => $r instanceof Halaman ? $r->slug : ''])),
            ...parent::actions(),
        ];
    }

    protected function filters(): array
    {
        return [Filter::toggle('terbit')->label(__('desa::desa.halaman.terbit'))];
    }
}
