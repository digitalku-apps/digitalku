<?php

declare(strict_types=1);

namespace App\Desa\Surat\Livewire;

use App\Desa\Support\MasterTable;
use App\Desa\Surat\Models\JenisSurat;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;

class JenisSuratTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.surat-jenis';
    }

    protected function drawer(): string
    {
        return 'desa-surat-jenis-form';
    }

    protected function query(): Builder
    {
        return JenisSurat::query()->withCount('surat');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.surat-jenis.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('kode')->label($t('kode'))->searchable(),
            Column::make('online')->label($t('online'))->boolean()->priority(2),
            Column::make('perlu_ttd')->label($t('perlu_ttd'))->boolean()->priority(2),
            Column::make('surat_count')->label($t('jumlah_surat'))->alignEnd()->priority(3),
            Column::make('aktif')->label(__('desa::desa.aktif'))->boolean(),
        ];
    }
}
