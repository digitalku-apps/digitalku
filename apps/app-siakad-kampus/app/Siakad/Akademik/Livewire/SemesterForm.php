<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SemesterForm extends MasterForm
{
    protected function model(): string
    {
        return Semester::class;
    }

    protected function permission(): string
    {
        return 'siakad.semester';
    }

    protected function drawerName(): string
    {
        return 'siakad-semester-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.semester.create' : 'siakad::siakad.semester.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.semester.'.$k);
        $jenis = [Semester::GANJIL => $t('jenis.1'), Semester::GENAP => $t('jenis.2'), Semester::PENDEK => $t('jenis.3')];
        $date = fn (string $name, string $after = '') => Field::date($name)->label($t($name))->rules(array_filter(['nullable', 'date', $after !== '' ? 'after_or_equal:data.'.$after : null]));

        return [
            Section::make($t('identity'), [
                Grid::make(2, [
                    Field::number('tahun')->label($t('tahun'))->required()->default((int) now()->format('Y'))
                        ->rules(['integer', 'min:2000', 'max:2100'])->help($t('tahun_help')),
                    Field::select('jenis')->label($t('jenis_label'))->required()->options($jenis)->rules([Rule::in(array_keys($jenis))]),
                    $date('mulai'), $date('selesai', 'mulai'),
                ]),
            ]),
            Section::make($t('periods'), [
                Grid::make(2, [
                    $date('krs_mulai'), $date('krs_selesai', 'krs_mulai'),
                    $date('revisi_mulai'), $date('revisi_selesai', 'revisi_mulai'),
                    $date('uts_mulai'), $date('uas_mulai'),
                    $date('nilai_batas'),
                ]),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $kode = $data['tahun'].$data['jenis'];
        if (Semester::query()->where('kode', $kode)->whereKeyNot($record->getKey() ?? 0)->exists()) {
            throw ValidationException::withMessages(['data.jenis' => __('siakad::siakad.semester.exists', ['kode' => $kode])]);
        }

        parent::fillRecord($record, $data);
    }
}
