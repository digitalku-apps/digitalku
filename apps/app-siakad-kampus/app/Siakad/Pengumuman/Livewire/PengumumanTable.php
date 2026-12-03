<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman\Livewire;

use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PengumumanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.pengumuman';
    }

    protected function drawer(): string
    {
        return 'siakad-pengumuman-form';
    }

    protected function query(): Builder
    {
        return Pengumuman::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->latest('terbit_at')->latest('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.pengumuman.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable()->sortable(),
            Column::make('prodi_id')->label($t('sasaran'))->format(fn ($v, Model $r) => $r instanceof Pengumuman ? $r->sasaran() : '')->priority(2),
            Column::make('terbit_at')->label($t('terbit_at'))->dateTime('j M Y H:i')->sortable(),
            Column::make('berakhir')->label($t('berakhir'))->date('j M Y')->priority(3),
            Column::make('publik')->label($t('publik'))->boolean()->priority(3),
            Column::make('dikirim_at')->label($t('sent'))->format(fn ($v) => $v !== null)->boolean()->priority(3),
        ];
    }
}
