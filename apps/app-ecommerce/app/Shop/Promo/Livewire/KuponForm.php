<?php

declare(strict_types=1);

namespace App\Shop\Promo\Livewire;

use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use App\Shop\Promo\Models\Coupon;
use App\Shop\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class KuponForm extends MasterForm
{
    private const DAFTAR = ['produk', 'kategori', 'kecuali_produk', 'kecuali_kategori'];

    protected function model(): string
    {
        return Coupon::class;
    }

    protected function permission(): string
    {
        return 'shop.kupon';
    }

    protected function drawerName(): string
    {
        return 'shop-kupon-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'shop::shop.kupon.create' : 'shop::shop.kupon.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shop::shop.kupon.'.$k);
        $jenis = (string) ($this->data['jenis'] ?? Coupon::PERSEN);
        $produk = fn () => Product::query()->orderBy('id')->get(['id', 'nama'])->mapWithKeys(fn (Product $p) => [$p->id => $p->nama()])->sort()->all();
        $kategori = fn () => Category::options();
        $daftar = ['array', 'max:200'];

        return [
            Grid::make(2, [
                Field::text('kode')->label($t('kode'))->help($t('kode_help'))->required()->unique('shop_coupons')
                    ->rules(['max:40', 'regex:/^[A-Za-z0-9_-]+$/']),
                Field::select('jenis')->label($t('jenis'))->required()->default(Coupon::PERSEN)
                    ->options(collect(Coupon::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all())->rules([Rule::in(Coupon::JENIS)]),
            ]),
            Field::text('deskripsi')->label($t('deskripsi'))->help($t('deskripsi_help'))->rules(['nullable', 'max:255']),
            Grid::make(2, [
                Field::number('nilai')->label($t('nilai'))->help($t('nilai_help'))->required()->default(10)
                    ->rules(['integer', $jenis === Coupon::PERSEN ? 'between:1,100' : 'min:1', 'max:1000000000'])->visibleWhen('jenis', [Coupon::PERSEN, Coupon::NOMINAL]),
                Field::number('maks_potongan')->label($t('maks_potongan'))->help($t('maks_potongan_help'))
                    ->rules(['nullable', 'integer', 'min:1', 'max:1000000000'])->visibleWhen('jenis', [Coupon::PERSEN, Coupon::ONGKIR]),
                Field::number('min_belanja')->label($t('min_belanja'))->help($t('min_belanja_help'))->default(0)->rules(['integer', 'min:0', 'max:1000000000']),
            ]),
            Grid::make(2, [
                Field::multiselect('produk')->label($t('produk'))->help($t('produk_help'))->options($produk)->searchable()->rules($daftar),
                Field::multiselect('kategori')->label($t('kategori'))->help($t('kategori_help'))->options($kategori)->searchable()->rules($daftar),
                Field::multiselect('kecuali_produk')->label($t('kecuali_produk'))->options($produk)->searchable()->rules($daftar),
                Field::multiselect('kecuali_kategori')->label($t('kecuali_kategori'))->options($kategori)->searchable()->rules($daftar),
            ]),
            Grid::make(2, [
                Field::number('batas_total')->label($t('batas_total'))->help($t('batas_help'))->rules(['nullable', 'integer', 'min:1', 'max:10000000']),
                Field::number('batas_per_pelanggan')->label($t('batas_per_pelanggan'))->help($t('batas_per_pelanggan_help'))->rules(['nullable', 'integer', 'min:1', 'max:10000']),
                Field::datetime('mulai_at')->label($t('mulai'))->rules(['nullable', 'date']),
                Field::datetime('selesai_at')->label($t('selesai'))->rules(['nullable', 'date', ...(($this->data['mulai_at'] ?? '') !== '' ? ['after:data.mulai_at'] : [])]),
            ]),
            Field::toggle('aktif')->label($t('aktif'))->default(true),
        ];
    }

    protected function load(string|int $id): array
    {
        $values = parent::load($id);
        foreach (self::DAFTAR as $k) {
            $values[$k] = array_map('strval', (array) ($values[$k] ?? []));
        }

        return $values;
    }

    protected function fillRecord(Model $record, array $data): void
    {
        foreach (self::DAFTAR as $k) {
            $ids = array_values(array_unique(array_map('intval', (array) ($data[$k] ?? []))));
            $data[$k] = $ids !== [] ? $ids : null;
        }
        foreach (['maks_potongan', 'batas_total', 'batas_per_pelanggan', 'mulai_at', 'selesai_at'] as $k) {
            $data[$k] = ($data[$k] ?? '') === '' ? null : $data[$k];
        }
        if (($data['jenis'] ?? null) === Coupon::ONGKIR) {
            $data['nilai'] = 0;
        } elseif (($data['jenis'] ?? null) === Coupon::NOMINAL) {
            $data['maks_potongan'] = null;
        }
        $data['min_belanja'] = (int) ($data['min_belanja'] ?? 0);
        parent::fillRecord($record, $data);
    }
}
