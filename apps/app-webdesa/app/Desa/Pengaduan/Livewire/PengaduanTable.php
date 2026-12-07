<?php

declare(strict_types=1);

namespace App\Desa\Pengaduan\Livewire;

use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Complaints, newest open ones first (spec 50 §11). */
class PengaduanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.pengaduan';
    }

    protected function drawer(): string
    {
        return 'desa-pengaduan-proses';
    }

    protected function query(): Builder
    {
        return Pengaduan::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByRaw("CASE status WHEN 'baru' THEN 1 WHEN 'diproses' THEN 2 ELSE 3 END")->orderByDesc('id');
    }

    /** Contact details are in the export, so only staff who handle complaints may export. */
    protected function exportable(): bool|string
    {
        return 'desa.pengaduan.update';
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.pengaduan.'.$k);

        return [
            Column::make('kode')->label($t('kode'))->searchable(),
            Column::make('created_at')->label($t('tanggal_masuk'))->date()->sortable()->priority(3),
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('kategori')->label($t('kategori'))->format(fn ($v) => $t('kategori_'.$v))->priority(2),
            Column::make('nama')->label($t('pelapor'))->searchable()->priority(3),
            Column::make('status')->label($t('status'))
                ->badge(collect(Pengaduan::WARNA)->mapWithKeys(fn ($w, $st) => [$t('status_'.$st) => $w])->all())
                ->format(fn ($v) => [$t('status_'.$v)]),
            Column::make('publik')->label($t('publik'))->boolean()->priority(3),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('kelola', $this->drawer())->label(__('desa::desa.pengaduan.kelola'))->icon('message-square-reply'),
            Action::make('delete')->label(__('desa::desa.delete'))->icon('trash-2')->danger()
                ->confirm(__('desa::desa.delete_confirm'))->can('desa.pengaduan.delete')
                ->handle(fn (Model $record) => $this->deleteRecord($record)),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('desa::desa.pengaduan.'.$k);

        return [
            Filter::select('status')->label($t('status'))->options(Pengaduan::statusOptions()),
            Filter::select('kategori')->label($t('kategori'))->options(Pengaduan::kategoriOptions()),
            Filter::toggle('publik')->label($t('publik')),
        ];
    }
}
