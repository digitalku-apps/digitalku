<?php

declare(strict_types=1);

namespace App\Siakad\Pmb\Livewire;

use App\Siakad\Keuangan\Kasir;
use App\Siakad\Pmb\Models\Gelombang;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class GelombangTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.pmb';
    }

    protected function drawer(): string
    {
        return 'siakad-pmb-gelombang-form';
    }

    protected function query(): Builder
    {
        return Gelombang::query()->withCount(['pendaftar' => fn (Builder $q) => $q->withoutGlobalScopes()]);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('mulai')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.pmb.'.$k);

        return [
            Column::make('nama')->label($t('gelombang'))->searchable()->sortable(),
            Column::make('angkatan')->label(__('siakad::siakad.mahasiswa.angkatan'))->sortable()->priority(2),
            Column::make('mulai')->label($t('mulai'))->date()->sortable(),
            Column::make('selesai')->label($t('selesai'))->date(),
            Column::make('biaya')->label($t('biaya'))->alignEnd()->priority(3)->format(fn ($v) => $v !== null ? Kasir::rupiah($v) : '—'),
            Column::make('pendaftar_count')->label($t('pendaftar'))->alignEnd()->priority(2),
            Column::make('aktif')->label(__('siakad::siakad.aktif'))->boolean(),
        ];
    }
}
