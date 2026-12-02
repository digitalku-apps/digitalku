<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan\Livewire;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Perkuliahan\Salin;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

class KelasTable extends MasterTable
{
    public function mount(): void
    {
        parent::mount();
        if (! isset($this->filters['semester_id']) && ($active = Semester::active()) !== null) {
            $this->filters['semester_id'] = (string) $active->id;
        }
    }

    protected function permission(): string
    {
        return 'siakad.kelas';
    }

    protected function drawer(): string
    {
        return 'siakad-kelas-form';
    }

    protected function query(): Builder
    {
        return Kelas::query()->with(['mataKuliah', 'prodi', 'dosen', 'jadwal.ruang']);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy(
            MataKuliah::withoutDataScope()->select('kode')->whereColumn('sia_mata_kuliah.id', 'sia_kelas.mata_kuliah_id')
        )->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.kelas.'.$k);
        $kelas = fn (Model $r) => $r instanceof Kelas ? $r : null;

        return [
            Column::make('mataKuliah.kode')->label(__('siakad::siakad.matakuliah.kode'))->searchable(),
            Column::make('mata_kuliah_id')->label(__('siakad::siakad.matakuliah.title'))
                ->format(fn ($v, Model $r) => (string) $kelas($r)?->mataKuliah?->getTranslation('nama', app()->getLocale())),
            Column::make('nama')->label($t('nama'))->sortable(),
            Column::make('sks')->label('SKS')->alignEnd()->priority(2)->format(fn ($v, Model $r) => (string) $kelas($r)?->mataKuliah?->sks),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->priority(3)->hidden()
                ->format(fn ($v, Model $r) => (string) $kelas($r)?->prodi?->label()),
            Column::make('dosen.nama')->label($t('dosen'))->searchable()->priority(2)
                ->format(fn ($v, Model $r) => $kelas($r)?->dosen->map(fn (Dosen $d) => $d->namaLengkap())->implode(', ') ?? ''),
            Column::make('jadwal')->label($t('jadwal'))->priority(2)
                ->format(fn ($v, Model $r) => $kelas($r)?->jadwal->map(fn (Jadwal $j) => $j->waktu().($j->ruang ? ' · '.$j->ruang->kode : ''))->implode('; ') ?? ''),
            Column::make('kuota')->label($t('kuota'))->alignEnd()->priority(3),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('semester_id')->label(__('siakad::siakad.semester.title'))->options(fn () => Semester::options()),
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('dosen')->label(__('siakad::siakad.kelas.dosen'))->options(fn () => Dosen::options())
                ->query(fn (Builder $q, string $id) => $q->whereHas('dosen', fn (Builder $d) => $d->whereKey((int) $id))),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('detail')->label(__('siakad::siakad.kelas.manage'))->icon('calendar-clock')
                ->url(fn (Model $r) => route('dk.siakad.admin.kelas.show', $r->getKey())),
            Action::make('presensi')->label(__('siakad::siakad.presensi.title'))->icon('clipboard-check')
                ->can(fn () => (auth()->user()?->can('siakad.presensi.view') ?? false) || (auth()->user()?->can('siakad.presensi.update') ?? false))
                ->url(fn (Model $r) => route('dk.siakad.admin.presensi.kelas', $r->getKey())),
            Action::make('nilai')->label(__('siakad::siakad.nilai.title'))->icon('graduation-cap')
                ->can(fn () => (auth()->user()?->can('siakad.nilai.view') ?? false) || (auth()->user()?->can('siakad.nilai.update') ?? false))
                ->url(fn (Model $r) => route('dk.siakad.admin.nilai.kelas', $r->getKey())),
            ...parent::actions(),
        ];
    }

    /** Copy classes, lecturers and schedule from the same term of the previous year (spec 20 §6). */
    #[On('siakad-kelas-copy')]
    public function copyPrevious(): void
    {
        abort_unless(auth()->user()?->can('siakad.kelas.create') ?? false, 403);
        $target = Semester::query()->find((int) ($this->filters['semester_id'] ?? 0)) ?? Semester::active();
        if ($target === null) {
            $this->dispatch('dk-toast', message: __('siakad::siakad.kelas.copy_no_semester'), type: 'danger');

            return;
        }

        $result = app(Salin::class)->fromPreviousYear($target);
        $this->dispatch('dk-toast', message: $result === null
            ? __('siakad::siakad.kelas.copy_no_source', ['semester' => $target->name()])
            : __('siakad::siakad.kelas.copied', ['count' => $result, 'semester' => $target->name()]), type: $result ? 'success' : 'warning');
    }
}
