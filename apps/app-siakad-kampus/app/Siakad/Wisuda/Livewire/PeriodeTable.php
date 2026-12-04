<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Livewire;

use App\Siakad\Support\MasterTable;
use App\Siakad\Wisuda\Models\Periode;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class PeriodeTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.wisuda';
    }

    protected function drawer(): string
    {
        return 'siakad-wisuda-periode-form';
    }

    protected function query(): Builder
    {
        return Periode::query()->withCount(['peserta' => fn (Builder $q) => $q->withoutGlobalScopes()]);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('daftar_mulai')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.wisuda.'.$k);

        return [
            Column::make('nama')->label($t('periode'))->searchable()->sortable(),
            Column::make('tanggal')->label($t('tanggal'))->date()->sortable(),
            Column::make('tempat')->label($t('tempat'))->priority(3),
            Column::make('daftar_mulai')->label($t('daftar_mulai'))->date()->priority(2),
            Column::make('daftar_selesai')->label($t('daftar_selesai'))->date()->priority(2),
            Column::make('peserta_count')->label($t('peserta'))->alignEnd(),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }
}
