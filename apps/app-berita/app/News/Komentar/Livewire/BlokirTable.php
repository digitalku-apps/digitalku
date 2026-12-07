<?php

declare(strict_types=1);

namespace App\News\Komentar\Livewire;

use App\News\Komentar\Models\Block;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Blocked commenters (email / IP); unblocking removes the row. */
class BlokirTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('news.komentar.blokir') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Block::query();
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.komentar.blokir.'.$k);

        return [
            Column::make('nilai')->label($t('nilai'))->searchable(),
            Column::make('jenis')->label($t('jenis'))->format(fn ($v) => $t('jenis_'.$v)),
            Column::make('created_at')->label($t('sejak'))->dateTime()->sortable(),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('news::news.komentar.blokir.'.$k);

        return [Filter::select('jenis')->label($t('jenis'))->options([Block::EMAIL => $t('jenis_email'), Block::IP => $t('jenis_ip')])];
    }

    protected function actions(): array
    {
        return [
            Action::make('delete')->label(__('news::news.komentar.blokir.buka'))->icon('unlock')->confirm(__('news::news.komentar.blokir.buka_confirm'))
                ->can('news.komentar.blokir')
                ->handle(function (Model $b) {
                    $b->delete();
                    $this->dispatch('dk-toast', message: __('news::news.komentar.blokir.dibuka'), type: 'success');
                }),
        ];
    }
}
