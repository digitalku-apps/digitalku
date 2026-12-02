<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Models\Krs;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** All KRS within the user's program scope (BAAK, kaprodi). */
class KrsTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.krs.view') ?? false, 403);
        parent::mount();
        if (! isset($this->filters['semester_id']) && ($active = Semester::active()) !== null) {
            $this->filters['semester_id'] = (string) $active->id;
        }
    }

    protected function query(): Builder
    {
        return Krs::query()->with(['mahasiswa.prodi', 'dosenWali'])->withSum('detail', 'sks')->latest('updated_at');
    }

    protected function exportable(): bool|string
    {
        return 'siakad.krs.export';
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.krs.'.$k);
        $status = fn (string $s) => $t('status_list.'.$s);
        $krs = fn (Model $r) => $r instanceof Krs ? $r : null;

        return [
            Column::make('mahasiswa.nim')->label('NIM')->searchable(),
            Column::make('mahasiswa.nama')->label(__('siakad::siakad.mahasiswa.nama'))->searchable(),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->priority(3)->format(fn ($v, Model $r) => (string) $krs($r)?->mahasiswa?->prodi?->label()),
            Column::make('dosen_wali_id')->label($t('dosen_wali'))->priority(3)->format(fn ($v, Model $r) => (string) $krs($r)?->dosenWali?->namaLengkap()),
            Column::make('detail_sum_sks')->label('SKS')->alignEnd()->format(fn ($v, Model $r) => (int) $v.' / '.$krs($r)?->batas_sks),
            Column::make('status')->label(__('siakad::siakad.status'))
                ->badge([$status('draf') => 'gray', $status('diajukan') => 'warning', $status('disetujui') => 'success', $status('dikembalikan') => 'danger'])
                ->format(fn ($v) => [$status((string) $v)]),
            Column::make('diajukan_at')->label($t('submitted_col'))->dateTime()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.krs.'.$k);

        return [
            Filter::select('semester_id')->label(__('siakad::siakad.semester.title'))->options(fn () => Semester::options()),
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('status')->label(__('siakad::siakad.status'))->options(collect(Krs::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all()),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('detail')->label(__('siakad::siakad.krs.open'))->icon('eye')
                ->url(fn (Model $r) => route('dk.siakad.admin.krs.show', $r->getKey())),
        ];
    }
}
