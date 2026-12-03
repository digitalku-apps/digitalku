<?php

declare(strict_types=1);

namespace App\Siakad\Edom\Livewire;

use App\Siakad\Edom\Models\Pertanyaan;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PertanyaanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.edom';
    }

    protected function drawer(): string
    {
        return 'siakad-edom-pertanyaan-form';
    }

    protected function query(): Builder
    {
        return Pertanyaan::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.edom.'.$k);

        return [
            Column::make('urutan')->label($t('urutan'))->sortable()->alignEnd(),
            Column::make('teks')->label($t('pertanyaan'))->searchable()
                ->format(fn ($v, Model $r) => $r instanceof Pertanyaan ? $r->getTranslation('teks', app()->getLocale()) : ''),
            Column::make('kelompok')->label($t('kelompok'))->priority(2),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }
}
