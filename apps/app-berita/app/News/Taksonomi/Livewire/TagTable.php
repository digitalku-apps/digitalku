<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Livewire;

use App\News\Support\MasterTable;
use App\News\Taksonomi\Models\Tag;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class TagTable extends MasterTable
{
    protected function permission(): string
    {
        return 'news.tag';
    }

    protected function drawer(): string
    {
        return 'news-tag-form';
    }

    protected function query(): Builder
    {
        return Tag::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.tag.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('slug')->label($t('slug'))->searchable()->priority(2),
            Column::make('created_at')->label(__('news::news.dibuat'))->date()->sortable()->priority(3),
        ];
    }
}
