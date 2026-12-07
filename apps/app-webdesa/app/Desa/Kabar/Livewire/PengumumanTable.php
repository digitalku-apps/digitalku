<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Models\Pengumuman;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PengumumanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.pengumuman';
    }

    protected function drawer(): string
    {
        return 'desa-pengumuman-form';
    }

    protected function query(): Builder
    {
        return Pengumuman::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('disematkan')->orderByDesc('mulai')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.pengumuman.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('mulai')->label($t('mulai'))->date()->sortable(),
            Column::make('selesai')->label($t('selesai'))->date()->sortable()->priority(2),
            Column::make('id')->label($t('status'))->badge(['tayang' => 'success', 'tidak_tayang' => 'gray'])->notExportable()
                ->format(fn ($v, Model $p) => [$p instanceof Pengumuman && $p->tayang() ? 'tayang' : 'tidak_tayang']),
            Column::make('disematkan')->label($t('disematkan'))->boolean()->priority(2),
        ];
    }
}
