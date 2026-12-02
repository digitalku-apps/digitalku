<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class FakultasForm extends MasterForm
{
    protected function model(): string
    {
        return Fakultas::class;
    }

    protected function permission(): string
    {
        return 'siakad.fakultas';
    }

    protected function drawerName(): string
    {
        return 'siakad-fakultas-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.fakultas.create' : 'siakad::siakad.fakultas.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.fakultas.'.$k);

        return [
            Grid::make(2, [
                Field::text('kode')->label($t('kode'))->required()->unique('sia_fakultas')->rules(['max:20']),
                Field::text('singkatan')->label($t('singkatan'))->rules(['max:20']),
            ]),
            Field::text('nama')->label($t('nama'))->required()->translatable()->rules(['max:150']),
            Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->default(true),
        ];
    }
}
