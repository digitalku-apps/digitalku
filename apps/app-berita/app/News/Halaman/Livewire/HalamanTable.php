<?php

declare(strict_types=1);

namespace App\News\Halaman\Livewire;

use App\News\Halaman\Models\Page;
use App\News\Support\MasterTable;
use App\News\Support\Url;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HalamanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'news.halaman';
    }

    protected function drawer(): string
    {
        return 'news-halaman-form';
    }

    protected function query(): Builder
    {
        return Page::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('judul');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.halaman.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('slug')->label($t('slug'))->searchable()->priority(3),
            Column::make('tampil_menu')->label($t('tampil_menu'))->boolean()->priority(2),
            Column::make('terbit')->label($t('terbit'))->boolean(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('lihat')->label(__('news::news.lihat_situs'))->icon('external-link')
                ->url(fn (Model $p) => Url::to('halaman', ['slug' => (string) $p->getAttribute('slug')])),
            ...parent::actions(),
        ];
    }
}
