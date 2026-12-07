<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Livewire;

use App\Desa\Support\MasterForm;
use App\Desa\Transparansi\Models\Apbdes;
use App\Desa\Transparansi\Models\ApbdesBaris;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class BarisForm extends MasterForm
{
    protected function model(): string
    {
        return ApbdesBaris::class;
    }

    protected function permission(): string
    {
        return 'desa.apbdes';
    }

    protected function drawerName(): string
    {
        return 'desa-apbdes-baris-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.apbdes-baris.create' : 'desa::desa.apbdes-baris.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.apbdes.'.$k);

        return [
            Grid::make(2, [
                Field::select('apbdes_id')->label($t('tahun'))->required()->options(fn () => Apbdes::options())->rules(['integer', 'exists:desa_apbdes,id']),
                Field::select('jenis')->label($t('jenis'))->required()->default(ApbdesBaris::BELANJA)->options(ApbdesBaris::jenisOptions()),
                Field::text('kode')->label($t('kode'))->help($t('kode_help'))->rules(['nullable', 'max:30']),
                Field::text('kelompok')->label($t('kelompok'))->help($t('kelompok_help'))->required()->rules(['max:150']),
            ]),
            Field::text('uraian')->label($t('uraian'))->required()->rules(['max:255']),
            Grid::make(3, [
                Field::number('anggaran')->label($t('anggaran'))->required()->default(0)->rules(['numeric', 'min:0', 'max:9999999999999']),
                Field::number('realisasi')->label($t('realisasi'))->default(0)->rules(['nullable', 'numeric', 'min:0', 'max:9999999999999']),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:99999']),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $data['realisasi'] = $data['realisasi'] ?? 0;
        parent::fillRecord($record, $data);
    }
}
