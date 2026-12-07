<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Models\Kategori;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class KategoriForm extends MasterForm
{
    protected function model(): string
    {
        return Kategori::class;
    }

    protected function permission(): string
    {
        return 'desa.kategori';
    }

    protected function drawerName(): string
    {
        return 'desa-kategori-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.kategori.create' : 'desa::desa.kategori.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.kategori.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->required()->rules(['max:100']),
            Grid::make(2, [
                Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_kabar_kategori')->rules(['nullable', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Kategori::class, (string) ($data['nama'] ?? ''), $record->getKey(), 'kategori');
        }
        parent::fillRecord($record, $data);
    }
}
