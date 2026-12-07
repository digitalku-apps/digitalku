<?php

declare(strict_types=1);

namespace App\News\Penulis\Livewire;

use App\News\Penulis\Models\Author;
use App\News\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PenulisTable extends MasterTable
{
    protected function permission(): string
    {
        return 'news.penulis';
    }

    protected function drawer(): string
    {
        return 'news-penulis-form';
    }

    protected function query(): Builder
    {
        return Author::query()->with('user');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.penulis.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('user_id')->label($t('akun'))->format(fn ($v, Model $a) => $a instanceof Author ? (string) $a->user?->username : '')->priority(2),
            Column::make('jabatan')->label($t('jabatan'))->searchable()->priority(2),
            Column::make('tampil_redaksi')->label($t('tampil_redaksi'))->boolean()->priority(3),
        ];
    }
}
