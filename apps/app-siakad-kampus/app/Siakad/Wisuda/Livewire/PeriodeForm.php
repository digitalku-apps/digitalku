<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Livewire;

use App\Siakad\Support\MasterForm;
use App\Siakad\Wisuda\Models\Periode;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class PeriodeForm extends MasterForm
{
    protected function model(): string
    {
        return Periode::class;
    }

    protected function permission(): string
    {
        return 'siakad.wisuda';
    }

    protected function drawerName(): string
    {
        return 'siakad-wisuda-periode-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.wisuda.periode_create' : 'siakad::siakad.wisuda.periode_edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.wisuda.'.$k);

        return [
            Field::text('nama')->label($t('periode'))->placeholder($t('periode_placeholder'))->required()->rules(['max:100']),
            Grid::make(2, [
                Field::date('tanggal')->label($t('tanggal'))->rules(['nullable', 'date']),
                Field::text('tempat')->label($t('tempat'))->rules(['nullable', 'max:150']),
                Field::date('daftar_mulai')->label($t('daftar_mulai'))->required()->rules(['date']),
                Field::date('daftar_selesai')->label($t('daftar_selesai'))->required()->rules(['date', 'after_or_equal:data.daftar_mulai']),
            ]),
            Field::textarea('keterangan')->label($t('keterangan'))->help($t('keterangan_help'))->rows(3)->rules(['nullable', 'max:2000']),
            Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->help($t('aktif_help'))->default(true),
        ];
    }
}
