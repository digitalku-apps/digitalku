<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SemesterTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.semester';
    }

    protected function drawer(): string
    {
        return 'siakad-semester-form';
    }

    protected function query(): Builder
    {
        return Semester::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('kode');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.semester.'.$k);
        $active = __('siakad::siakad.semester.active');

        return [
            Column::make('kode')->label($t('kode'))->searchable()->sortable(),
            Column::make('tahun')->label($t('nama'))->format(fn ($v, Model $r) => $r instanceof Semester ? $r->name() : ''),
            Column::make('mulai')->label($t('mulai'))->date()->priority(2),
            Column::make('selesai')->label($t('selesai'))->date()->priority(2),
            Column::make('krs_mulai')->label($t('krs'))->priority(3)
                ->format(fn ($v, Model $r) => $r instanceof Semester && $r->krs_mulai ? $r->krs_mulai->translatedFormat('j M').' – '.($r->krs_selesai?->translatedFormat('j M Y') ?? '…') : ''),
            Column::make('aktif')->label(__('siakad::siakad.status'))->badge([$active => 'success'])
                ->format(fn ($v) => $v ? [$active] : []),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('activate')->label(__('siakad::siakad.semester.activate'))->icon('circle-check')
                ->confirm(__('siakad::siakad.semester.activate_confirm'))->can('siakad.semester.update')
                ->visible(fn (Model $r) => $r instanceof Semester && ! $r->aktif)
                ->handle(function (Model $r) {
                    if ($r instanceof Semester) {
                        $r->activate();
                        $this->dispatch('dk-toast', message: __('siakad::siakad.semester.activated', ['name' => $r->name()]), type: 'success');
                    }
                }),
            ...parent::actions(),
        ];
    }
}
