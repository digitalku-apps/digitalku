<?php

declare(strict_types=1);

namespace App\Desa\Galeri\Livewire;

use App\Desa\Galeri\Models\Video;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class VideoTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.galeri';
    }

    protected function drawer(): string
    {
        return 'desa-video-form';
    }

    protected function query(): Builder
    {
        return Video::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('tanggal')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.video.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('url')->label($t('url'))->priority(3),
            Column::make('tanggal')->label($t('tanggal'))->date()->sortable(),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }
}
