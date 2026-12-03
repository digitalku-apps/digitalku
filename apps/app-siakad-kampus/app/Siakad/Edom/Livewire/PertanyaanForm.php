<?php

declare(strict_types=1);

namespace App\Siakad\Edom\Livewire;

use App\Siakad\Edom\Models\Pertanyaan;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class PertanyaanForm extends MasterForm
{
    protected function model(): string
    {
        return Pertanyaan::class;
    }

    protected function permission(): string
    {
        return 'siakad.edom';
    }

    protected function drawerName(): string
    {
        return 'siakad-edom-pertanyaan-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.edom.create' : 'siakad::siakad.edom.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.edom.'.$k);

        return [
            Field::textarea('teks')->label($t('pertanyaan'))->required()->translatable()->rows(2)->rules(['max:500']),
            Grid::make(2, [
                Field::text('kelompok')->label($t('kelompok'))->help($t('kelompok_help'))->rules(['nullable', 'max:50']),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
            ]),
            Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->help($t('aktif_help'))->default(true),
        ];
    }
}
