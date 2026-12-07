<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Models\Agenda;
use App\Desa\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;

class AgendaForm extends MasterForm
{
    protected function model(): string
    {
        return Agenda::class;
    }

    protected function permission(): string
    {
        return 'desa.agenda';
    }

    protected function drawerName(): string
    {
        return 'desa-agenda-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.agenda.create' : 'desa::desa.agenda.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.agenda.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Field::textarea('deskripsi')->label($t('deskripsi'))->rows(4)->rules(['nullable', 'max:5000']),
            Grid::make(2, [
                Field::datetime('mulai')->label($t('mulai'))->required(),
                Field::datetime('selesai')->label($t('selesai'))->rules(['nullable', 'after_or_equal:data.mulai']),
                Field::text('lokasi')->label($t('lokasi'))->rules(['nullable', 'max:200']),
                Field::text('penyelenggara')->label($t('penyelenggara'))->rules(['nullable', 'max:150']),
            ]),
        ];
    }
}
