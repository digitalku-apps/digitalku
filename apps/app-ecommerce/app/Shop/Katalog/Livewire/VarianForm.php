<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Variant;
use App\Shop\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Edit one variant (price, codes, shipping size, stock policy). Stock itself changes in the stock drawer. */
class VarianForm extends MasterForm
{
    protected function model(): string
    {
        return Variant::class;
    }

    protected function permission(): string
    {
        return 'shop.produk';
    }

    protected function drawerName(): string
    {
        return 'shop-varian-form';
    }

    protected function title(): ?string
    {
        $variant = $this->recordId !== null ? Variant::query()->with(['product', 'values'])->find($this->recordId) : null;

        return $variant !== null ? __('shop::shop.varian.edit').': '.$variant->fullName() : __('shop::shop.varian.edit');
    }

    public function open(array $params = []): void
    {
        // Variants are created from the product (or its variant setup), never here.
        if (! isset($params['id'])) {
            return;
        }
        parent::open($params);
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shop::shop.varian.'.$k);
        $p = fn (string $k) => __('shop::shop.produk.'.$k);

        return [
            Grid::make(2, [
                Field::text('sku')->label($p('sku'))->required()->unique('shop_variants')->rules(['max:64', 'regex:/^[A-Za-z0-9._-]+$/']),
                Field::text('barcode')->label($t('barcode'))->help($t('barcode_help'))->unique('shop_variants')->rules(['nullable', 'max:64']),
                Field::number('harga')->label($p('harga'))->required()->rules(['integer', 'min:0', 'max:999999999999']),
                Field::number('harga_coret')->label($t('harga_coret'))->help($t('harga_coret_help'))->rules(['nullable', 'integer', 'min:0', 'max:999999999999']),
                Field::number('harga_modal')->label($t('harga_modal'))->help($t('harga_modal_help'))->rules(['nullable', 'integer', 'min:0', 'max:999999999999']),
                Field::number('berat')->label($p('berat'))->help($p('berat_help'))->rules(['integer', 'min:0', 'max:1000000']),
            ]),
            Grid::make(3, [
                Field::number('panjang')->label($t('panjang'))->rules(['nullable', 'integer', 'min:0', 'max:10000']),
                Field::number('lebar')->label($t('lebar'))->rules(['nullable', 'integer', 'min:0', 'max:10000']),
                Field::number('tinggi')->label($t('tinggi'))->rules(['nullable', 'integer', 'min:0', 'max:10000']),
            ]),
            Field::toggle('kelola_stok')->label($t('kelola_stok'))->help($t('kelola_stok_help'))->default(true),
            Field::toggle('izinkan_habis')->label($t('izinkan_habis'))->help($t('izinkan_habis_help'))->default(false)->visibleWhen('kelola_stok', true),
            Field::toggle('aktif')->label(__('shop::shop.aktif'))->default(true),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $data['sku'] = strtoupper((string) $data['sku']);
        $data['barcode'] = ($data['barcode'] ?? '') !== '' ? $data['barcode'] : null;
        $data['berat'] = (int) ($data['berat'] ?? 0);
        if (($data['harga_coret'] ?? null) !== null && (int) $data['harga_coret'] <= (int) $data['harga']) {
            throw ValidationException::withMessages(['data.harga_coret' => __('shop::shop.varian.err.harga_coret')]);
        }
        parent::fillRecord($record, $data);
    }
}
