<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan\Livewire;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KelasForm extends MasterForm
{
    protected function model(): string
    {
        return Kelas::class;
    }

    protected function permission(): string
    {
        return 'siakad.kelas';
    }

    protected function drawerName(): string
    {
        return 'siakad-kelas-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.kelas.create' : 'siakad::siakad.kelas.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.kelas.'.$k);
        $prodi = Prodi::options();
        $prodiId = is_numeric($this->data['prodi_id'] ?? null) ? (int) $this->data['prodi_id'] : null;
        $mk = $prodiId === null ? [] : MataKuliah::query()->where('prodi_id', $prodiId)->where('aktif', true)->orderBy('kode')->get()
            ->mapWithKeys(fn (MataKuliah $m) => [$m->id => $m->label().' · '.$m->sks.' SKS'])->all();
        $semester = Semester::options();

        return [
            Field::select('semester_id')->label(__('siakad::siakad.semester.title'))->required()->default(Semester::active()?->id)
                ->options($semester)->rules([Rule::in(array_map('strval', array_keys($semester)))]),
            Field::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->required()->options($prodi)
                ->rules([Rule::in(array_map('strval', array_keys($prodi)))]),
            Field::select('mata_kuliah_id')->label(__('siakad::siakad.matakuliah.title'))->required()->options($mk)->searchable()
                ->rules([Rule::in(array_map('strval', array_keys($mk)))]),
            Grid::make(3, [
                Field::text('nama')->label($t('nama'))->required()->default('A')->rules(['max:10', 'regex:/^[0-9A-Za-z\- ]+$/'])->help($t('nama_help')),
                Field::number('kuota')->label($t('kuota'))->rules(['nullable', 'integer', 'min:1', 'max:1000']),
                Field::select('bahasa')->label($t('bahasa'))->required()->default('id')->options(['id' => 'Indonesia', 'en' => 'English', 'ar' => 'العربية']),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $data['nama'] = strtoupper(trim((string) $data['nama']));
        $duplicate = Kelas::withoutDataScope()->where('semester_id', $data['semester_id'])->where('mata_kuliah_id', $data['mata_kuliah_id'])
            ->where('nama', $data['nama'])->when($record->exists, fn ($q) => $q->whereKeyNot($record->getKey()))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['data.nama' => __('siakad::siakad.kelas.duplicate')]);
        }

        parent::fillRecord($record, $data);
    }
}
