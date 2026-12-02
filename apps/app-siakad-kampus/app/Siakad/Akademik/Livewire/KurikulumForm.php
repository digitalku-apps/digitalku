<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Validation\Rule;

class KurikulumForm extends MasterForm
{
    protected function model(): string
    {
        return Kurikulum::class;
    }

    protected function permission(): string
    {
        return 'siakad.kurikulum';
    }

    protected function drawerName(): string
    {
        return 'siakad-kurikulum-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.kurikulum.create' : 'siakad::siakad.kurikulum.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.kurikulum.'.$k);
        $prodi = Prodi::options();

        return [
            Field::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->required()->options($prodi)
                ->rules([Rule::in(array_map('strval', array_keys($prodi)))])->disabled(! $this->isCreating()),
            Grid::make(2, [
                Field::text('nama')->label($t('nama'))->required()->rules(['max:100'])->placeholder('Kurikulum 2024'),
                Field::number('tahun_mulai')->label($t('tahun_mulai'))->required()->default((int) now()->format('Y'))->rules(['integer', 'min:2000', 'max:2100']),
            ]),
            Field::toggle('aktif')->label(__('siakad::siakad.aktif'))->default(true),
        ];
    }
}
