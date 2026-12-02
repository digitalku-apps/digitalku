<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Keuangan\Kasir;
use App\Siakad\Keuangan\Models\Pembayaran;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Payments within scope; defaults to proofs waiting for verification. */
class PembayaranTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tagihan.verify') ?? false, 403);
        parent::mount();
        $this->filters['status'] ??= Pembayaran::MENUNGGU;
    }

    protected function query(): Builder
    {
        return Pembayaran::query()->with('tagihan.mahasiswa')->latest('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $p = fn (Model $r) => $r instanceof Pembayaran ? $r : null;
        $s = fn (string $k) => $t('payment_status.'.$k);

        return [
            Column::make('tanggal')->label($t('date'))->date()->sortable(),
            Column::make('tagihan_id')->label($t('bill'))->format(fn ($v, Model $r) => (string) $p($r)?->tagihan?->nomor),
            Column::make('user_id')->label(__('siakad::siakad.mahasiswa.title'))->format(fn ($v, Model $r) => trim($p($r)?->tagihan?->mahasiswa?->nim.' — '.$p($r)?->tagihan?->mahasiswa?->nama, ' —')),
            Column::make('metode')->label($t('method'))->priority(2)->format(fn ($v) => $t('method_'.$v)),
            Column::make('jumlah')->label($t('amount'))->alignEnd()->format(fn ($v) => Kasir::rupiah($v)),
            Column::make('status')->label(__('siakad::siakad.status'))
                ->badge([$s('menunggu') => 'warning', $s('diterima') => 'success', $s('ditolak') => 'danger'])->format(fn ($v) => [$s((string) $v)]),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.payment_status.'.$k);

        return [Filter::select('status')->label(__('siakad::siakad.status'))->options(['menunggu' => $t('menunggu'), 'diterima' => $t('diterima'), 'ditolak' => $t('ditolak')])];
    }

    protected function actions(): array
    {
        return [
            Action::make('detail')->label(__('siakad::siakad.keuangan.open'))->icon('eye')
                ->url(fn (Model $r) => route('dk.siakad.admin.keuangan.tagihan.show', (int) $r->getAttribute('tagihan_id'))),
        ];
    }
}
