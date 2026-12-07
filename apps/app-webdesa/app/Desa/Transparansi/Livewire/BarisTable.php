<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Livewire;

use App\Desa\Support\MasterTable;
use App\Desa\Transparansi\Models\Apbdes;
use App\Desa\Transparansi\Models\ApbdesBaris;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Budget lines of every fiscal year; filter by year and kind. */
class BarisTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.apbdes';
    }

    protected function drawer(): string
    {
        return 'desa-apbdes-baris-form';
    }

    protected function query(): Builder
    {
        return ApbdesBaris::query()->with('apbdes');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('apbdes_id')->orderByRaw("CASE jenis WHEN 'pendapatan' THEN 1 WHEN 'belanja' THEN 2 WHEN 'pembiayaan_penerimaan' THEN 3 ELSE 4 END")
            ->orderBy('urutan')->orderBy('kode')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.apbdes.'.$k);
        $jenis = ApbdesBaris::jenisOptions();

        return [
            Column::make('apbdes.tahun')->label($t('tahun')),
            Column::make('jenis')->label($t('jenis'))->format(fn ($v) => $jenis[$v] ?? $v)->priority(2),
            Column::make('kode')->label($t('kode'))->searchable()->priority(3),
            Column::make('kelompok')->label($t('kelompok'))->searchable()->priority(2),
            Column::make('uraian')->label($t('uraian'))->searchable(),
            Column::make('anggaran')->label($t('anggaran'))->alignEnd()->sortable()->format(fn ($v) => ApbdesBaris::rupiah($v)),
            Column::make('realisasi')->label($t('realisasi'))->alignEnd()->format(fn ($v) => ApbdesBaris::rupiah($v)),
            Column::make('id')->label('%')->alignEnd()->notExportable()->priority(3)
                ->format(fn ($v, Model $r) => $r instanceof ApbdesBaris ? Apbdes::persenLabel(Apbdes::persen((float) $r->realisasi, (float) $r->anggaran)) : '–'),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('desa::desa.apbdes.'.$k);

        return [
            Filter::select('apbdes_id')->label($t('tahun'))->options(fn () => Apbdes::options()),
            Filter::select('jenis')->label($t('jenis'))->options(ApbdesBaris::jenisOptions()),
        ];
    }
}
