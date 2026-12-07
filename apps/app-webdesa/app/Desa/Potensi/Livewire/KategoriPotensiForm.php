<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\KategoriPotensi;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class KategoriPotensiForm extends MasterForm
{
    protected function model(): string
    {
        return KategoriPotensi::class;
    }

    protected function permission(): string
    {
        return 'desa.potensi';
    }

    protected function drawerName(): string
    {
        return 'desa-potensi-kategori-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.potensi-kategori.create' : 'desa::desa.potensi-kategori.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.potensi-kategori.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->required()->rules(['max:100']),
            Grid::make(2, [
                Field::text('ikon')->label($t('ikon'))->help($t('ikon_help'))->rules(['nullable', 'max:40', 'regex:/^[a-z0-9-]+$/']),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (! $record->exists) {
            $data['slug'] = Slug::unique(KategoriPotensi::class, (string) ($data['nama'] ?? ''), null, 'kategori');
        }
        parent::fillRecord($record, $data);
    }
}
