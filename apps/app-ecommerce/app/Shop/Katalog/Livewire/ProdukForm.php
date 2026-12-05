<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Katalog;
use App\Shop\Katalog\Models\Brand;
use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Media;
use App\Shop\Katalog\Models\Product;
use App\Shop\Support\MasterForm;
use App\Shop\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Product details. Creating a simple/digital product also sets its SKU,
 * price and opening stock; variants of variable products are set on the
 * product page.
 */
class ProdukForm extends MasterForm
{
    protected function model(): string
    {
        return Product::class;
    }

    protected function permission(): string
    {
        return 'shop.produk';
    }

    protected function drawerName(): string
    {
        return 'shop-produk-form';
    }

    protected function drawerSize(): string
    {
        return 'xl';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'shop::shop.produk.create' : 'shop::shop.produk.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shop::shop.produk.'.$k);
        $single = [Product::SEDERHANA, Product::DIGITAL];
        $fields = [];

        if ($this->isCreating()) {
            $fields[] = Field::radio('tipe')->label($t('tipe'))->required()->default(Product::SEDERHANA)
                ->options(collect(Product::TIPE)->mapWithKeys(fn ($v) => [$v => $t('tipe_'.$v)])->all())
                ->help($t('tipe_help'))->rules([Rule::in(Product::TIPE)]);
        }

        $fields[] = Field::text('nama')->label($t('nama'))->required()->translatable()->rules(['max:150']);
        if (! $this->isCreating()) {
            $fields[] = Field::text('slug')->label(__('shop::shop.kategori.slug'))->help(__('shop::shop.kategori.slug_help'))
                ->required()->unique('shop_products')->rules(['max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']);
        }
        $fields[] = Grid::make(2, [
            Field::multiselect('categories')->label($t('kategori'))->options(fn () => Category::options())->searchable()
                ->rules(['array', 'max:20']),
            Field::select('brand_id')->label($t('merek'))->options(fn () => Brand::options())->searchable()
                ->rules(['nullable', 'integer', 'exists:shop_brands,id']),
        ]);

        if ($this->isCreating()) {
            $fields[] = Grid::make(2, [
                Field::text('sku')->label($t('sku'))->help($t('sku_help'))->unique('shop_variants', 'sku')
                    ->rules(['nullable', 'max:56', 'regex:/^[A-Za-z0-9._-]+$/'])->visibleWhen('tipe', $single),
                Field::number('harga')->label($t('harga'))->required()->default(0)->rules(['integer', 'min:0', 'max:999999999999'])->visibleWhen('tipe', $single),
                Field::number('berat')->label($t('berat'))->help($t('berat_help'))->default(0)->rules(['integer', 'min:0', 'max:1000000'])->visibleWhen('tipe', Product::SEDERHANA),
                Field::number('stok_awal')->label($t('stok_awal'))->default(0)->rules(['integer', 'min:0', 'max:10000000'])->visibleWhen('tipe', Product::SEDERHANA),
            ]);
        }

        return [
            ...$fields,
            Field::textarea('ringkasan')->label($t('ringkasan'))->translatable()->rows(2)->rules(['max:300']),
            Field::editor('deskripsi')->label($t('deskripsi'))->translatable(),
            Field::image('gambar')->label($t('gambar'))->help($t('gambar_help'))->disk(Product::DISK, 'toko/produk')->maxSize(3072)->mediaPicker(),
            Grid::make(2, [
                Field::select('status')->label($t('status'))->required()->default('draf')
                    ->options(collect(Product::STATUS)->mapWithKeys(fn ($v) => [$v => $t('status_'.$v)])->all())->rules([Rule::in(Product::STATUS)]),
                Field::toggle('unggulan')->label($t('unggulan'))->help($t('unggulan_help'))->default(false),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        $values = parent::load($id);
        $values['categories'] = Product::query()->findOrFail($id)->categories()->pluck('shop_categories.id')->map(fn ($v) => (string) $v)->all();

        return $values;
    }

    protected function save(array $data): mixed
    {
        if (! $this->isCreating()) {
            return parent::save($data);
        }
        abort_unless(auth()->user()?->can('shop.produk.create') ?? false, 403);
        $product = app(Katalog::class)->buat($data);
        $this->redirectRoute('dk.shop.admin.produk.show', $product->id);

        return $product;
    }

    protected function extraFields(): array
    {
        return ['categories', 'sku', 'harga', 'berat', 'stok_awal', 'tipe'];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Product::class, $data['nama'] ?? null, $record->getKey(), 'produk');
        }
        if (array_key_exists('gambar', $data) && $record->getOriginal('gambar') !== $data['gambar']) {
            Media::delete($record->getOriginal('gambar'), Product::DISK);
        }
        parent::fillRecord($record, $data);
    }

    protected function afterPersist(Model $record, array $data): void
    {
        /** @var Product $record */
        $record->categories()->sync(array_map('intval', (array) ($data['categories'] ?? [])));
        $this->dispatch('shop-produk-updated');
    }
}
