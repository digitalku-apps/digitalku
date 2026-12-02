<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Support\MasterForm;
use App\Siakad\Support\ValidSkala;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Database\Eloquent\Model;

class ProdiForm extends MasterForm
{
    protected function model(): string
    {
        return Prodi::class;
    }

    protected function permission(): string
    {
        return 'siakad.prodi';
    }

    protected function drawerName(): string
    {
        return 'siakad-prodi-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.prodi.create' : 'siakad::siakad.prodi.edit');
    }

    /** Scoped: a kaprodi can only open their own prodi. */
    protected function find(string|int $id): Model
    {
        return Prodi::query()->findOrFail($id);
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.prodi.'.$k);

        return [
            Section::make($t('identity'), [
                Grid::make(2, [
                    Field::text('kode')->label($t('kode'))->required()->unique('sia_prodi')->rules(['max:20'])->help($t('kode_help')),
                    Field::select('fakultas_id')->label($t('fakultas'))->required()->options(fn () => Fakultas::options())
                        ->rules(['integer', 'exists:sia_fakultas,id']),
                    Field::select('jenjang')->label($t('jenjang'))->required()->options(array_combine(Prodi::JENJANG, Prodi::JENJANG))
                        ->rules(['in:'.implode(',', Prodi::JENJANG)]),
                    Field::text('gelar')->label($t('gelar'))->rules(['max:30'])->placeholder('S.Kom.'),
                ]),
                Field::text('nama')->label($t('nama'))->required()->translatable()->rules(['max:150']),
            ]),
            Section::make($t('academic'), [
                Grid::make(2, [
                    Field::text('akreditasi')->label($t('akreditasi'))->rules(['max:30'])->placeholder('Unggul'),
                    Field::date('akreditasi_berlaku')->label($t('akreditasi_berlaku')),
                    Field::number('sks_lulus')->label($t('sks_lulus'))->required()->default(144)->rules(['integer', 'min:1', 'max:400']),
                    Field::text('nilai_lulus')->label($t('nilai_lulus'))->required()->default('C')->rules(['max:3']),
                ]),
                Field::textarea('skala_nilai')->label($t('skala_nilai'))->rows(4)->help($t('skala_nilai_help'))
                    ->rules(['nullable', 'string', 'max:500', new ValidSkala]),
                Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->default(true),
            ]),
        ];
    }
}
