<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Models\Dispensasi;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** KRS dispensations (permission to fill in the KRS before paying) within scope. */
class DispensasiTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.dispensasi';
    }

    protected function drawer(): string
    {
        return 'siakad-dispensasi-form';
    }

    protected function query(): Builder
    {
        return Dispensasi::query()->with(['mahasiswa', 'semester'])->latest('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $d = fn (Model $r) => $r instanceof Dispensasi ? $r : null;

        return [
            Column::make('mahasiswa.nim')->label('NIM')->searchable(),
            Column::make('mahasiswa.nama')->label(__('siakad::siakad.mahasiswa.nama'))->searchable(),
            Column::make('semester_id')->label(__('siakad::siakad.semester.title'))->format(fn ($v, Model $r) => (string) $d($r)?->semester?->name()),
            Column::make('alasan')->label($t('reason'))->priority(3),
            Column::make('berlaku_sampai')->label($t('valid_until'))->date(),
            Column::make('id')->label(__('siakad::siakad.status'))
                ->badge([$t('valid') => 'success', $t('expired') => 'gray'])
                ->format(fn ($v, Model $r) => [$d($r)?->berlaku() ? $t('valid') : $t('expired')]),
        ];
    }

    protected function filters(): array
    {
        return [Filter::select('semester_id')->label(__('siakad::siakad.semester.title'))->options(fn () => Semester::options())];
    }
}
