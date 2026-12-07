<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\Produk;
use App\Desa\Potensi\Models\Umkm;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class ProdukForm extends MasterForm
{
    protected function model(): string
    {
        return Produk::class;
    }

    protected function permission(): string
    {
        return 'desa.umkm';
    }

    protected function drawerName(): string
    {
        return 'desa-produk-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.produk.create' : 'desa::desa.produk.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.produk.'.$k);

        return [
            Field::select('umkm_id')->label($t('umkm'))->required()->searchable()->options(fn () => Umkm::options())->rules(['integer', 'exists:desa_umkm,id']),
            Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
            Grid::make(2, [
                Field::number('harga')->label($t('harga'))->help($t('harga_help'))->rules(['nullable', 'numeric', 'min:0', 'max:999999999']),
                Field::text('satuan')->label($t('satuan'))->help($t('satuan_help'))->rules(['nullable', 'max:30']),
            ]),
            Field::textarea('deskripsi')->label($t('deskripsi'))->rows(3)->rules(['nullable', 'max:2000']),
            Field::image('foto')->label($t('foto'))->disk(Produk::DISK, 'desa/umkm')->maxSize(3072)->mediaPicker(),
            Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (array_key_exists('foto', $data) && $record->getOriginal('foto') !== $data['foto']) {
            Media::delete($record->getOriginal('foto'), Produk::DISK);
        }
        parent::fillRecord($record, $data);
    }
}
