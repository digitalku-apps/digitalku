<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Livewire;

use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use App\Desa\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class LembagaForm extends MasterForm
{
    protected function model(): string
    {
        return Lembaga::class;
    }

    protected function permission(): string
    {
        return 'desa.lembaga';
    }

    protected function drawerName(): string
    {
        return 'desa-lembaga-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.lembaga.create' : 'desa::desa.lembaga.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.lembaga.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
            Grid::make(2, [
                Field::text('singkatan')->label($t('singkatan'))->rules(['nullable', 'max:30']),
                Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_lembaga')->rules(['nullable', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            ]),
            Field::editor('deskripsi')->label($t('deskripsi')),
            Field::image('logo')->label($t('logo'))->disk(Lembaga::DISK, 'desa/lembaga')->maxSize(2048)->mediaPicker(),
            Grid::make(2, [
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Lembaga::class, (string) (($data['singkatan'] ?? '') ?: ($data['nama'] ?? '')), $record->getKey(), 'lembaga', 150);
        }
        if (array_key_exists('logo', $data) && $record->getOriginal('logo') !== $data['logo']) {
            Media::delete($record->getOriginal('logo'), Lembaga::DISK);
        }
        parent::fillRecord($record, $data);
    }
}
