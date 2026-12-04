<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Keuangan\Kasir;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Keuangan\Penerimaan;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Accepted payments for the receipts report; the summary above follows its filters. */
class PenerimaanTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tagihan.view') ?? false, 403);
        parent::mount();
        $this->filters = Penerimaan::filters($this->filters);
    }

    public function updated(string $property): void
    {
        parent::updated($property);
        $this->filters = Penerimaan::filters($this->filters);
        $this->dispatch('siakad-penerimaan-filters', filters: $this->filters);
    }

    public function removeFilter(string $name): void
    {
        parent::removeFilter($name);
        $this->filters = Penerimaan::filters($this->filters);
        $this->dispatch('siakad-penerimaan-filters', filters: $this->filters);
    }

    public function resetFilters(): void
    {
        parent::resetFilters();
        $this->filters = Penerimaan::filters($this->filters);
        $this->dispatch('siakad-penerimaan-filters', filters: $this->filters);
    }

    protected function query(): Builder
    {
        // Filters are applied here (not per Filter) so the summary and the export match exactly.
        return Penerimaan::query($this->filters)->with('tagihan.mahasiswa')->latest('tanggal')->latest('id');
    }

    protected function exportable(): bool|string
    {
        return 'siakad.tagihan.export';
    }

    protected function exportTitle(): string
    {
        return __('siakad::siakad.keuangan.report.title');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $p = fn (Model $r) => $r instanceof Pembayaran ? $r : null;

        return [
            Column::make('tanggal')->label($t('date'))->date()->sortable(),
            Column::make('nomor')->label($t('receipt'))->priority(2),
            Column::make('tagihan_id')->label($t('bill'))->format(fn ($v, Model $r) => (string) $p($r)?->tagihan?->nomor)->priority(3),
            Column::make('user_id')->label(__('siakad::siakad.mahasiswa.title'))->format(fn ($v, Model $r) => trim($p($r)?->tagihan?->mahasiswa?->nim.' — '.$p($r)?->tagihan?->mahasiswa?->nama, ' —')),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->format(fn ($v) => (string) Prodi::withoutDataScope()->find((int) $v)?->label())->priority(3),
            Column::make('metode')->label($t('method'))->format(fn ($v) => $t('method_'.$v))->priority(2),
            Column::make('jumlah')->label($t('amount'))->alignEnd()->format(fn ($v) => Kasir::rupiah($v)),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $none = fn (Builder $q) => $q; // applied in query()

        return [
            Filter::date('dari')->label($t('report.from'))->query($none),
            Filter::date('sampai')->label($t('report.to'))->query($none),
            Filter::select('prodi')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options())->query($none),
            Filter::select('jenis')->label($t('jenis'))->options(collect(Tarif::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all())->query($none),
            Filter::select('metode')->label($t('method'))->options([Pembayaran::TRANSFER => $t('method_transfer'), Pembayaran::TUNAI => $t('method_tunai'), Pembayaran::ONLINE => $t('method_online')])->query($none),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('receipt')->label(__('siakad::siakad.keuangan.receipt'))->icon('printer')
                ->url(fn (Model $r) => route('dk.siakad.admin.keuangan.kuitansi', (int) $r->getKey())),
        ];
    }
}
