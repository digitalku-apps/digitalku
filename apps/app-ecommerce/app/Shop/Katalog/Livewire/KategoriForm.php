<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Media;
use App\Shop\Support\MasterForm;
use App\Shop\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class KategoriForm extends MasterForm
{
    protected function model(): string
    {
        return Category::class;
    }

    protected function permission(): string
    {
        return 'shop.kategori';
    }

    protected function drawerName(): string
    {
        return 'shop-kategori-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'shop::shop.kategori.create' : 'shop::shop.kategori.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shop::shop.kategori.'.$k);
        $self = $this->recordId !== null ? (int) $this->recordId : null;

        return [
            Field::text('nama')->label($t('nama'))->required()->translatable()->rules(['max:100']),
            Field::select('parent_id')->label($t('induk'))->options(fn () => Category::options($self))->searchable()
                ->rules(['nullable', 'integer', 'exists:shop_categories,id']),
            Field::text('slug')->label($t('slug'))->help($t('slug_help'))->unique('shop_categories')->rules(['nullable', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::textarea('deskripsi')->label($t('deskripsi'))->translatable()->rows(3)->rules(['max:1000']),
            Field::image('gambar')->label($t('gambar'))->disk(Category::DISK, 'toko/kategori')->maxSize(2048)->mediaPicker(),
            Grid::make(2, [
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('aktif')->label(__('shop::shop.aktif'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Category::class, $data['nama'] ?? null, $record->getKey(), 'kategori');
        }
        if (array_key_exists('gambar', $data) && $record->getOriginal('gambar') !== $data['gambar']) {
            Media::delete($record->getOriginal('gambar'), Category::DISK);
        }
        parent::fillRecord($record, $data);
    }
}
