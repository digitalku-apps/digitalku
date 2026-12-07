<?php

declare(strict_types=1);

namespace App\Desa\Surat\Livewire;

use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Models\Surat;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Letter requests and the outgoing-letter archive (spec 50 §10). */
class SuratTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('desa.surat.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Surat::query()->with('jenis', 'penduduk');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByRaw("CASE status WHEN 'diajukan' THEN 1 WHEN 'menunggu_ttd' THEN 2 WHEN 'diproses' THEN 3 ELSE 4 END")->orderByDesc('id');
    }

    protected function exportable(): bool|string
    {
        return 'desa.surat.view';
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.surat.'.$k);
        $s = fn (Model $r): ?Surat => $r instanceof Surat ? $r : null;

        return [
            Column::make('kode')->label($t('kode'))->searchable(),
            Column::make('created_at')->label($t('tanggal_masuk'))->date()->sortable()->priority(3),
            Column::make('jenis.nama')->label($t('jenis')),
            Column::make('penduduk_id')->label($t('pemohon'))->format(fn ($v, Model $r) => $s($r)?->penduduk->nama ?? ''),
            Column::make('sumber')->label($t('sumber'))->format(fn ($v) => $t('sumber_'.$v))->priority(3),
            Column::make('status')->label($t('status'))
                ->badge(collect(Surat::WARNA)->mapWithKeys(fn ($w, $st) => [$t('status_'.$st) => $w])->all())
                ->format(fn ($v) => [$t('status_'.$v)]),
            Column::make('nomor')->label($t('nomor'))->searchable()->priority(2),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('kelola', 'desa-surat-proses')->label(__('desa::desa.surat.kelola'))->icon('clipboard-check'),
            Action::make('unduh')->label(__('desa::desa.surat.unduh_pdf'))->icon('download')
                ->visible(fn (Model $r) => $r instanceof Surat && $r->selesai())->url(fn (Model $r) => route('dk.desa.admin.surat.unduh', $r->getKey())),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('desa::desa.surat.'.$k);

        return [
            Filter::select('status')->label($t('status'))->options(collect(Surat::STATUS)->mapWithKeys(fn ($st) => [$st => $t('status_'.$st)])->all()),
            Filter::select('jenis_id')->label($t('jenis'))->options(fn () => JenisSurat::options()),
            Filter::select('sumber')->label($t('sumber'))->options(['online' => $t('sumber_online'), 'kantor' => $t('sumber_kantor')]),
            Filter::select('tahun')->label($t('tahun'))->advanced()
                ->options(fn () => Surat::query()->whereNotNull('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun', 'tahun')->all()),
        ];
    }
}
