<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Models\Agenda;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class AgendaTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.agenda';
    }

    protected function drawer(): string
    {
        return 'desa-agenda-form';
    }

    protected function query(): Builder
    {
        return Agenda::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('mulai');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.agenda.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('mulai')->label($t('mulai'))->dateTime()->sortable(),
            Column::make('lokasi')->label($t('lokasi'))->searchable()->priority(2),
            Column::make('penyelenggara')->label($t('penyelenggara'))->priority(3),
        ];
    }
}
