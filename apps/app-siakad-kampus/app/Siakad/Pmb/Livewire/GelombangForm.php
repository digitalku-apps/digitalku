<?php

declare(strict_types=1);

namespace App\Siakad\Pmb\Livewire;

use App\Siakad\Pmb\Models\Gelombang;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class GelombangForm extends MasterForm
{
    protected function model(): string
    {
        return Gelombang::class;
    }

    protected function permission(): string
    {
        return 'siakad.pmb';
    }

    protected function drawerName(): string
    {
        return 'siakad-pmb-gelombang-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.pmb.gelombang_create' : 'siakad::siakad.pmb.gelombang_edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.pmb.'.$k);

        return [
            Grid::make(3, [
                Field::text('nama')->label($t('gelombang'))->placeholder($t('gelombang_placeholder'))->required()->columnSpan(2)->rules(['max:100']),
                Field::number('angkatan')->label(__('siakad::siakad.mahasiswa.angkatan'))->required()->default((int) now()->format('Y'))
                    ->rules(['integer', 'min:2000', 'max:2100']),
            ]),
            Grid::make(3, [
                Field::date('mulai')->label($t('mulai'))->required()->rules(['date']),
                Field::date('selesai')->label($t('selesai'))->required()->rules(['date', 'after_or_equal:data.mulai']),
                Field::number('biaya')->label($t('biaya'))->help($t('biaya_help'))->rules(['nullable', 'numeric', 'min:0', 'max:999999999']),
            ]),
            Field::textarea('keterangan')->label($t('keterangan'))->help($t('keterangan_help'))->rows(4)->rules(['nullable', 'max:2000']),
            Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->help($t('aktif_help'))->default(true),
        ];
    }
}
