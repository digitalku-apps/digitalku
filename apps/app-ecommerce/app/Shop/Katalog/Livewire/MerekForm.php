<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Brand;
use App\Shop\Katalog\Models\Media;
use App\Shop\Support\MasterForm;
use App\Shop\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Database\Eloquent\Model;

class MerekForm extends MasterForm
{
    protected function model(): string
    {
        return Brand::class;
    }

    protected function permission(): string
    {
        return 'shop.merek';
    }

    protected function drawerName(): string
    {
        return 'shop-merek-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'shop::shop.merek.create' : 'shop::shop.merek.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shop::shop.merek.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->required()->unique('shop_brands')->rules(['max:100']),
            Field::text('slug')->label($t('slug'))->help(__('shop::shop.kategori.slug_help'))->unique('shop_brands')->rules(['nullable', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::image('logo')->label($t('logo'))->disk(Brand::DISK, 'toko/merek')->maxSize(1024)->mediaPicker(),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Brand::class, (string) ($data['nama'] ?? ''), $record->getKey(), 'merek');
        }
        if (array_key_exists('logo', $data) && $record->getOriginal('logo') !== $data['logo']) {
            Media::delete($record->getOriginal('logo'), Brand::DISK);
        }
        parent::fillRecord($record, $data);
    }
}
