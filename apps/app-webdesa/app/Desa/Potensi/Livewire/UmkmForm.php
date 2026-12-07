<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\Umkm;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use App\Desa\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class UmkmForm extends MasterForm
{
    protected function model(): string
    {
        return Umkm::class;
    }

    protected function permission(): string
    {
        return 'desa.umkm';
    }

    protected function drawerName(): string
    {
        return 'desa-umkm-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.umkm.create' : 'desa::desa.umkm.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.umkm.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
            Grid::make(2, [
                Field::text('pemilik')->label($t('pemilik'))->rules(['nullable', 'max:150']),
                Field::select('kategori')->label($t('kategori'))->required()->default('kuliner')
                    ->options(collect(Umkm::KATEGORI)->mapWithKeys(fn ($k) => [$k => $t('kategori_'.$k)])->all()),
            ]),
            Field::textarea('deskripsi')->label($t('deskripsi'))->rows(4)->rules(['nullable', 'max:3000']),
            Field::image('foto')->label($t('foto'))->disk(Umkm::DISK, 'desa/umkm')->maxSize(3072)->mediaPicker(),
            Grid::make(2, [
                Field::tel('whatsapp')->label($t('whatsapp'))->help($t('whatsapp_help'))->rules(['nullable', 'max:20', 'regex:/^[0-9 +\-]{9,20}$/']),
                Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_umkm')->rules(['nullable', 'max:170', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            ]),
            Field::text('alamat')->label($t('alamat'))->rules(['nullable', 'max:255']),
            Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Umkm::class, (string) ($data['nama'] ?? ''), $record->getKey(), 'umkm', 150);
        }
        if (array_key_exists('foto', $data) && $record->getOriginal('foto') !== $data['foto']) {
            Media::delete($record->getOriginal('foto'), Umkm::DISK);
        }
        parent::fillRecord($record, $data);
    }
}
