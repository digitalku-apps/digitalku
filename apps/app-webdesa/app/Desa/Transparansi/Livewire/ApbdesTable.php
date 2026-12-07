<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Livewire;

use App\Desa\Support\MasterTable;
use App\Desa\Transparansi\Models\Apbdes;
use App\Desa\Transparansi\Models\ApbdesBaris;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Fiscal years of the village budget with their income/spending totals. */
class ApbdesTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.apbdes';
    }

    protected function drawer(): string
    {
        return 'desa-apbdes-form';
    }

    protected function query(): Builder
    {
        $jumlah = fn (string $jenis, string $kolom) => ApbdesBaris::query()->whereColumn('apbdes_id', 'desa_apbdes.id')
            ->where('jenis', $jenis)->selectRaw("COALESCE(SUM({$kolom}), 0)");

        return Apbdes::query()->select('desa_apbdes.*')
            ->selectSub($jumlah(ApbdesBaris::PENDAPATAN, 'anggaran'), 'pendapatan_total')
            ->selectSub($jumlah(ApbdesBaris::BELANJA, 'anggaran'), 'belanja_total')
            ->selectSub($jumlah(ApbdesBaris::BELANJA, 'realisasi'), 'belanja_realisasi')
            ->withCount('baris');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('tahun');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.apbdes.'.$k);
        $status = collect(Apbdes::STATUS)->mapWithKeys(fn ($s) => [$t('status_'.$s) => ['rancangan' => 'warning', 'ditetapkan' => 'success', 'perubahan' => 'info'][$s]])->all();

        return [
            Column::make('tahun')->label($t('tahun'))->sortable()->searchable(),
            Column::make('status')->label($t('status'))->badge($status)->format(fn ($v) => [$t('status_'.$v)]),
            Column::make('pendapatan_total')->label($t('total_pendapatan'))->alignEnd()->format(fn ($v) => ApbdesBaris::rupiah($v)),
            Column::make('belanja_total')->label($t('total_belanja'))->alignEnd()->format(fn ($v) => ApbdesBaris::rupiah($v)),
            Column::make('belanja_realisasi')->label($t('realisasi_belanja'))->alignEnd()->priority(2)
                ->format(fn ($v, Model $r) => Apbdes::persenLabel(Apbdes::persen((float) $v, (float) $r->getAttribute('belanja_total')))),
            Column::make('baris_count')->label($t('jumlah_baris'))->alignEnd()->priority(3),
            Column::make('terbit')->label($t('terbit'))->boolean(),
        ];
    }
}
