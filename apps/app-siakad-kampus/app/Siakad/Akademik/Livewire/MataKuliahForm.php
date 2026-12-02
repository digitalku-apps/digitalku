<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MataKuliahForm extends MasterForm
{
    protected function model(): string
    {
        return MataKuliah::class;
    }

    protected function permission(): string
    {
        return 'siakad.matakuliah';
    }

    protected function drawerName(): string
    {
        return 'siakad-matakuliah-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.matakuliah.create' : 'siakad::siakad.matakuliah.edit');
    }

    protected function extraFields(): array
    {
        return ['prasyarat', 'nilai_prasyarat'];
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.matakuliah.'.$k);
        $prodi = Prodi::options();
        $sks = fn (string $name) => Field::number($name)->label($t($name))->default(0)->rules(['integer', 'min:0', 'max:24']);
        $prodiId = is_numeric($this->data['prodi_id'] ?? null) ? (int) $this->data['prodi_id'] : null;

        return [
            Section::make($t('identity'), [
                Grid::make(2, [
                    Field::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->required()->options($prodi)
                        ->rules([Rule::in(array_map('strval', array_keys($prodi)))]),
                    Field::text('kode')->label($t('kode'))->required()->rules(['max:20']),
                ]),
                Field::text('nama')->label($t('nama'))->required()->translatable()->rules(['max:150']),
                Field::select('jenis')->label($t('jenis'))->required()->default('wajib')
                    ->options(collect(MataKuliah::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_list.'.$j)])->all()),
            ]),
            Section::make('SKS', [
                Grid::make(4, [$sks('sks_tatap_muka'), $sks('sks_praktikum'), $sks('sks_lapangan'), $sks('sks_simulasi')]),
            ]),
            Section::make($t('prasyarat'), [
                Field::multiselect('prasyarat')->label($t('prasyarat'))->help($t('prasyarat_help'))->searchable()
                    ->options(fn () => $prodiId === null ? [] : MataKuliah::options($prodiId, is_numeric($this->recordId) ? (int) $this->recordId : null)),
                Field::text('nilai_prasyarat')->label($t('nilai_prasyarat'))->default('C')->rules(['max:3']),
                Field::textarea('deskripsi')->label($t('deskripsi'))->rows(3)->rules(['max:2000']),
                Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->default(true),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        $values = parent::load($id);
        $mk = $this->find($id);
        if ($mk instanceof MataKuliah) {
            $values['prasyarat'] = $mk->prasyarat->pluck('id')->map(fn ($i) => (string) $i)->all();
            $values['nilai_prasyarat'] = $mk->prasyarat->first()?->pivot?->getAttribute('nilai_minimal') ?? 'C';
        }

        return $values;
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $exists = MataKuliah::withoutDataScope()->where('prodi_id', $data['prodi_id'] ?? 0)->where('kode', $data['kode'] ?? '')
            ->whereKeyNot($record->getKey() ?? 0)->exists();
        if ($exists) {
            throw ValidationException::withMessages(['data.kode' => __('siakad::siakad.matakuliah.kode_taken')]);
        }
        if ((int) ($data['sks_tatap_muka'] ?? 0) + (int) ($data['sks_praktikum'] ?? 0) + (int) ($data['sks_lapangan'] ?? 0) + (int) ($data['sks_simulasi'] ?? 0) < 1) {
            throw ValidationException::withMessages(['data.sks_tatap_muka' => __('siakad::siakad.matakuliah.sks_required')]);
        }

        parent::fillRecord($record, $data);
    }

    protected function afterPersist(Model $record, array $data): void
    {
        if (! $record instanceof MataKuliah) {
            return;
        }

        // Only courses of the same program, never itself.
        $allowed = MataKuliah::withoutDataScope()->where('prodi_id', $record->prodi_id)->whereKeyNot($record->id)
            ->whereIn('id', array_map('intval', (array) ($data['prasyarat'] ?? [])))->pluck('id');
        $nilai = (string) ($data['nilai_prasyarat'] ?? 'C') ?: 'C';
        $record->prasyarat()->sync($allowed->mapWithKeys(fn ($id) => [$id => ['nilai_minimal' => $nilai]])->all());
    }
}
