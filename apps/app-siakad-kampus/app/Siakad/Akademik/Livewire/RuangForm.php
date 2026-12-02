<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class RuangForm extends MasterForm
{
    protected function model(): string
    {
        return Ruang::class;
    }

    protected function permission(): string
    {
        return 'siakad.ruang';
    }

    protected function drawerName(): string
    {
        return 'siakad-ruang-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.ruang.create' : 'siakad::siakad.ruang.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.ruang.'.$k);

        return [
            Grid::make(2, [
                Field::text('kode')->label($t('kode'))->required()->unique('sia_ruang')->rules(['max:20']),
                Field::number('kapasitas')->label($t('kapasitas'))->required()->default(40)->rules(['integer', 'min:1', 'max:2000']),
            ]),
            Field::text('nama')->label($t('nama'))->required()->rules(['max:100']),
            Field::text('gedung')->label($t('gedung'))->rules(['max:100']),
            Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->default(true),
        ];
    }
}
