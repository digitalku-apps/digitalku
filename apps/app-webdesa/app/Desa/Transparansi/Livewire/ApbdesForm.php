<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Livewire;

use App\Desa\Support\MasterForm;
use App\Desa\Transparansi\Models\Apbdes;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class ApbdesForm extends MasterForm
{
    protected function model(): string
    {
        return Apbdes::class;
    }

    protected function permission(): string
    {
        return 'desa.apbdes';
    }

    protected function drawerName(): string
    {
        return 'desa-apbdes-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.apbdes.create' : 'desa::desa.apbdes.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.apbdes.'.$k);

        return [
            Grid::make(2, [
                Field::number('tahun')->label($t('tahun'))->required()->default((int) now()->format('Y'))->unique('desa_apbdes')->rules(['integer', 'min:2000', 'max:2100']),
                Field::select('status')->label($t('status'))->required()->default('rancangan')
                    ->options(collect(Apbdes::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_'.$s)])->all()),
                Field::text('nomor_perdes')->label($t('nomor_perdes'))->rules(['nullable', 'max:100']),
                Field::date('tanggal_penetapan')->label($t('tanggal_penetapan'))->rules(['nullable']),
            ]),
            Field::textarea('keterangan')->label($t('keterangan'))->rows(3)->rules(['nullable', 'max:2000']),
            Field::toggle('terbit')->label($t('terbit'))->help($t('terbit_help'))->default(true),
        ];
    }
}
