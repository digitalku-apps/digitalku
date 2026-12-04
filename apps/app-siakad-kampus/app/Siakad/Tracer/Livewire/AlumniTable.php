<?php

declare(strict_types=1);

namespace App\Siakad\Tracer\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Tracer\Models\Tracer;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Graduates within the user's scope with their tracer study answers. */
class AlumniTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tracer.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Mahasiswa::query()->where('status', 'lulus')->with(['prodi', 'tracer'])->latest('tanggal_lulus');
    }

    protected function exportable(): bool|string
    {
        return 'siakad.tracer.view';
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.tracer.'.$k);
        $tr = fn (Model $r) => $r instanceof Mahasiswa ? $r->tracer : null;

        return [
            Column::make('nim')->label('NIM')->searchable()->sortable(),
            Column::make('nama')->label(__('siakad::siakad.mahasiswa.nama'))->searchable(),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->priority(2)
                ->format(fn ($v, Model $r) => $r instanceof Mahasiswa ? (string) $r->prodi?->label() : ''),
            Column::make('tanggal_lulus')->label($t('tanggal_lulus'))->date()->sortable()->priority(2),
            Column::make('tracer_status')->label($t('field.status'))
                ->format(fn ($v, Model $r) => $tr($r) !== null ? $t('status_list.'.$tr($r)->status) : '—'),
            Column::make('tracer_instansi')->label($t('field.instansi'))->priority(3)->format(fn ($v, Model $r) => (string) $tr($r)?->instansi),
            Column::make('tracer_tunggu')->label($t('field.waktu_tunggu'))->alignEnd()->priority(3)->format(fn ($v, Model $r) => $tr($r)?->waktu_tunggu !== null ? (string) $tr($r)->waktu_tunggu : ''),
            Column::make('tracer_kontak')->label($t('field.telepon'))->priority(4)->format(fn ($v, Model $r) => (string) ($tr($r)->telepon ?? ($r instanceof Mahasiswa ? $r->telepon : ''))),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.tracer.'.$k);
        $tahun = fn () => Mahasiswa::query()->where('status', 'lulus')->whereNotNull('tanggal_lulus')->pluck('tanggal_lulus')
            ->map(fn ($d) => (int) substr((string) $d, 0, 4))->unique()->sortDesc()->mapWithKeys(fn ($y) => [$y => (string) $y])->all();

        return [
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('tahun')->label($t('tahun_lulus'))->options($tahun)
                ->query(fn (Builder $q, $v) => $q->whereYear('tanggal_lulus', (int) $v)),
            Filter::select('isi')->label($t('filled'))->options(['1' => $t('filled_yes'), '0' => $t('filled_no')])
                ->query(fn (Builder $q, $v) => $v === '1' ? $q->has('tracer') : $q->doesntHave('tracer')),
            Filter::select('status_kerja')->label($t('field.status'))
                ->options(collect(Tracer::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all())
                ->query(fn (Builder $q, $v) => $q->whereHas('tracer', fn (Builder $w) => $w->where('status', $v))),
        ];
    }
}
