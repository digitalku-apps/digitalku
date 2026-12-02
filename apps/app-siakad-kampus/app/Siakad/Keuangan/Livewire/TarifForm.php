<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Validation\Rule;

class TarifForm extends MasterForm
{
    protected function model(): string
    {
        return Tarif::class;
    }

    protected function permission(): string
    {
        return 'siakad.tarif';
    }

    protected function drawerName(): string
    {
        return 'siakad-tarif-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.keuangan.tarif_create' : 'siakad::siakad.keuangan.tarif_edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $prodi = Prodi::options(); // limited to the user's program scope

        return [
            Grid::make(2, [
                Field::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->required()->options($prodi)->rules([Rule::in(array_keys($prodi))]),
                Field::select('jenis')->label($t('jenis'))->required()->default('ukt')
                    ->options(collect(Tarif::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all())->rules([Rule::in(Tarif::JENIS)]),
            ]),
            Field::text('nama')->label($t('nama'))->required()->rules(['max:100'])->help($t('nama_help')),
            Grid::make(2, [
                Field::number('angkatan')->label(__('siakad::siakad.mahasiswa.angkatan'))->rules(['nullable', 'integer', 'min:1990', 'max:2100'])->help($t('empty_all')),
                Field::text('kelompok_ukt')->label($t('kelompok_ukt'))->rules(['nullable', 'max:10'])->help($t('empty_all')),
            ]),
            Field::number('nominal')->label($t('nominal'))->required()->rules(['numeric', 'min:0', 'max:999999999999']),
            Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->default(true),
        ];
    }
}
