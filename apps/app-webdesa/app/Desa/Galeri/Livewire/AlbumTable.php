<?php

declare(strict_types=1);

namespace App\Desa\Galeri\Livewire;

use App\Desa\Galeri\Models\Album;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AlbumTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.galeri';
    }

    protected function drawer(): string
    {
        return 'desa-album-form';
    }

    protected function query(): Builder
    {
        return Album::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('tanggal')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.album.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('tanggal')->label($t('tanggal'))->date()->sortable(),
            Column::make('foto')->label($t('jumlah_foto'))->alignEnd()->notExportable()->format(fn ($v, Model $a) => $a instanceof Album ? count($a->foto ?? []) : 0),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }
}
