<?php

declare(strict_types=1);

namespace App\Siakad\Pmb\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Pmb\Models\Gelombang;
use App\Siakad\Pmb\Models\Pendaftar;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Applicants within the user's program scope (first choice). */
class PendaftarTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.pmb.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Pendaftar::query()->with(['gelombang', 'prodi1', 'prodiDiterima'])->latest('id');
    }

    protected function exportable(): bool|string
    {
        return 'siakad.pmb.view';
    }

    /** @return array<string, string> */
    public static function statusBadges(): array
    {
        $s = fn (string $k) => __('siakad::siakad.pmb.status_list.'.$k);

        return [$s(Pendaftar::BARU) => 'info', $s(Pendaftar::DIVERIFIKASI) => 'warning', $s(Pendaftar::DITERIMA) => 'success', $s(Pendaftar::DITOLAK) => 'danger'];
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.pmb.'.$k);
        $p = fn (Model $r) => $r instanceof Pendaftar ? $r : null;

        return [
            Column::make('nomor')->label($t('nomor'))->searchable()->sortable(),
            Column::make('nama')->label($t('field.nama'))->searchable(),
            Column::make('prodi1_id')->label($t('field.prodi1_id'))->priority(2)
                ->format(fn ($v, Model $r) => (string) ($p($r)?->prodiDiterima?->label() ?? $p($r)?->prodi1?->label())),
            Column::make('gelombang_id')->label($t('gelombang'))->priority(3)->format(fn ($v, Model $r) => (string) $p($r)?->gelombang?->nama),
            Column::make('telepon')->label($t('field.telepon'))->priority(3),
            Column::make('status')->label(__('siakad::siakad.status'))->badge(self::statusBadges())
                ->format(fn ($v) => [$t('status_list.'.$v)]),
            Column::make('created_at')->label($t('tanggal_daftar'))->date()->sortable()->priority(2),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('gelombang_id')->label(__('siakad::siakad.pmb.gelombang'))
                ->options(fn () => Gelombang::query()->orderByDesc('mulai')->pluck('nama', 'id')->all()),
            Filter::select('prodi1_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('status')->label(__('siakad::siakad.status'))
                ->options(collect(Pendaftar::STATUS)->mapWithKeys(fn ($s) => [$s => __('siakad::siakad.pmb.status_list.'.$s)])->all()),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('detail')->label(__('siakad::siakad.pmb.open'))->icon('eye')
                ->url(fn (Model $r) => route('dk.siakad.admin.pmb.show', $r->getKey())),
        ];
    }
}
