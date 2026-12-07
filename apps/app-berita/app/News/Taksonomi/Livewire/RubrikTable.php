<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Livewire;

use App\News\Support\MasterTable;
use App\News\Taksonomi\Models\Category;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class RubrikTable extends MasterTable
{
    protected function permission(): string
    {
        return 'news.rubrik';
    }

    protected function drawer(): string
    {
        return 'news-rubrik-form';
    }

    protected function query(): Builder
    {
        return Category::query()->with('parent');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByRaw('COALESCE(parent_id, id)')->orderByRaw('parent_id IS NOT NULL')->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.rubrik.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->html(fn (Model $c) => $c instanceof Category
                ? new HtmlString('<span class="inline-flex items-center gap-2"><span class="size-2.5 shrink-0 rounded-full" style="background:'.e($c->warna ?: '#9ca3af').'"></span>'.e($c->path()).'</span>')
                : new HtmlString('')),
            Column::make('slug')->label($t('slug'))->searchable()->priority(3),
            Column::make('urutan')->label($t('urutan'))->alignEnd()->sortable()->priority(3),
            Column::make('tampil_menu')->label($t('tampil_menu'))->boolean()->priority(2),
            Column::make('aktif')->label(__('news::news.aktif'))->boolean(),
        ];
    }
}
