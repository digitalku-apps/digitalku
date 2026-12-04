<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Wisuda\Models\Periode;
use App\Siakad\Wisuda\Models\Peserta;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/** Graduation participants within the user's program scope. */
class PesertaTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.wisuda.view') ?? false, 403);
        parent::mount();
    }

    #[On('siakad-wisuda-changed')]
    public function refreshTable(): void {}

    protected function query(): Builder
    {
        return Peserta::query()->with(['mahasiswa', 'prodi', 'periode'])->latest('id');
    }

    protected function exportable(): bool|string
    {
        return 'siakad.wisuda.view';
    }

    /** @return array<string, string> */
    public static function badges(): array
    {
        $s = fn (string $k) => __('siakad::siakad.wisuda.status_list.'.$k);

        return [$s('diajukan') => 'info', $s('disetujui') => 'warning', $s('ditolak') => 'danger', $s('lulus') => 'success'];
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.wisuda.'.$k);
        $p = fn (Model $r) => $r instanceof Peserta ? $r : null;

        return [
            Column::make('mahasiswa.nim')->label('NIM')->searchable(),
            Column::make('mahasiswa.nama')->label(__('siakad::siakad.mahasiswa.nama'))->searchable(),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->priority(2)->format(fn ($v, Model $r) => (string) $p($r)?->prodi?->label()),
            Column::make('periode_id')->label($t('periode'))->priority(3)->format(fn ($v, Model $r) => (string) $p($r)?->periode?->nama),
            Column::make('judul_ta')->label($t('judul_ta'))->searchable()->priority(3),
            Column::make('ipk')->label('IPK')->alignEnd()->sortable(),
            Column::make('sks')->label('SKS')->alignEnd()->priority(2),
            Column::make('mahasiswa.nomor_ijazah')->label(__('siakad::siakad.mahasiswa.nomor_ijazah'))->priority(3),
            Column::make('predikat')->label($t('predikat'))->priority(2)->format(fn ($v) => $v ? $t('predikat_list.'.$v) : '—'),
            Column::make('status')->label(__('siakad::siakad.status'))->badge(self::badges())
                ->format(fn ($v, Model $r) => [$t('status_list.'.($p($r)?->tahap() ?? $v))]),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.wisuda.'.$k);

        return [
            Filter::select('periode_id')->label($t('periode'))->options(fn () => Periode::options()),
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('status')->label(__('siakad::siakad.status'))
                ->options(collect(Peserta::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all()),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('decide', 'siakad-wisuda-keputusan')->label(__('siakad::siakad.wisuda.decide'))->icon('gavel')
                ->can('siakad.wisuda.update')->visible(fn (Model $r) => $r instanceof Peserta && ! $r->sudahYudisium()),
            Action::drawer('ijazah', 'siakad-wisuda-ijazah')->label(__('siakad::siakad.wisuda.ijazah'))->icon('file-badge')
                ->can('siakad.wisuda.update')->visible(fn (Model $r) => $r instanceof Peserta && $r->sudahYudisium()),
            Action::make('print-ijazah')->label(__('siakad::siakad.wisuda.print_ijazah'))->icon('printer')
                ->can('siakad.wisuda.view')->visible(fn (Model $r) => $r instanceof Peserta && $r->sudahYudisium())
                ->url(fn (Model $r) => route('dk.siakad.admin.wisuda.ijazah', $r->getKey())),
            Action::make('delete')->label(__('siakad::siakad.delete'))->icon('trash-2')->danger()->confirm(__('siakad::siakad.delete_confirm'))
                ->can('siakad.wisuda.delete')->visible(fn (Model $r) => $r instanceof Peserta && ! $r->sudahYudisium())
                ->handle(function (Model $r) {
                    $r->delete();
                    $this->dispatch('dk-toast', message: __('siakad::siakad.deleted'), type: 'success');
                }),
        ];
    }
}
