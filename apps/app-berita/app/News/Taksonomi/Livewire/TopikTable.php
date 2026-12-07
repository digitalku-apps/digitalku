<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Livewire;

use App\News\Support\MasterTable;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class TopikTable extends MasterTable
{
    protected function permission(): string
    {
        return 'news.topik';
    }

    protected function drawer(): string
    {
        return 'news-topik-form';
    }

    protected function query(): Builder
    {
        return Topic::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.topik.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('slug')->label($t('slug'))->searchable()->priority(3),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
            Column::make('aktif')->label(__('news::news.aktif'))->boolean(),
        ];
    }
}
