<?php

declare(strict_types=1);

namespace App\Shop\Katalog;

use App\Shop\Katalog\Models\Attribute;
use App\Shop\Katalog\Models\AttributeValue;
use App\Shop\Katalog\Models\Product;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Stok;
use App\Shop\Support\Slug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Creating products and generating the variants of variable products (spec 30 §4). */
class Katalog
{
    public function __construct(private readonly Stok $stok) {}

    /**
     * New product; simple and digital products get their single variant at once.
     *
     * @param  array<string, mixed>  $data  product attributes + categories, and for simple/digital: sku, harga, stok_awal
     */
    public function buat(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $tipe = (string) $data['tipe'];
            $product = new Product;
            $product->fill(collect($data)->only(['tipe', 'nama', 'ringkasan', 'deskripsi', 'brand_id', 'status', 'unggulan', 'gambar'])->all());
            $product->slug = Slug::unique(Product::class, $data['nama'] ?? null, null, 'produk');
            $product->save();
            $product->categories()->sync((array) ($data['categories'] ?? []));

            if ($tipe !== Product::BERVARIASI) {
                $variant = $product->variants()->create([
                    'sku' => $this->sku($data['sku'] ?? null, $product),
                    'harga' => (int) ($data['harga'] ?? 0),
                    'berat' => (int) ($data['berat'] ?? 0),
                    'kelola_stok' => $tipe !== Product::DIGITAL,
                ]);
                $awal = (int) ($data['stok_awal'] ?? 0);
                if ($awal > 0 && $variant->kelola_stok) {
                    $this->stok->ubah($variant, $awal, StockMovement::AWAL);
                }
            }

            return $product;
        });
    }

    /**
     * Variable products: keep one variant per combination of the chosen values.
     * New combinations are created (price copied from the first variant); dropped
     * ones are deleted, or switched off when they already have stock history.
     *
     * @param  array<int|string, list<int|string>>  $pilihan  attribute id → chosen value ids
     * @return array{dibuat: int, dihapus: int, dinonaktifkan: int}
     */
    public function aturVarian(Product $product, array $pilihan): array
    {
        if (! $product->isVariable()) {
            throw ValidationException::withMessages(['pilihan' => __('shop::shop.varian.err.not_variable')]);
        }

        $pilihan = array_filter(array_map(fn ($ids) => array_values(array_unique(array_map('intval', (array) $ids))), $pilihan));
        if ($pilihan === []) {
            throw ValidationException::withMessages(['pilihan' => __('shop::shop.varian.err.empty')]);
        }

        /** @var array<int, list<AttributeValue>> $values */
        $values = [];
        foreach ($pilihan as $attributeId => $ids) {
            $attribute = Attribute::query()->findOrFail((int) $attributeId);
            $found = $attribute->values()->whereIn('id', $ids)->get()->all();
            if (count($found) !== count($ids)) {
                throw ValidationException::withMessages(['pilihan' => __('shop::shop.varian.err.value')]);
            }
            $values[$attribute->id] = $found;
        }
        $combinations = [[]];
        foreach ($values as $list) {
            $next = [];
            foreach ($combinations as $combo) {
                foreach ($list as $value) {
                    $next[] = [...$combo, $value];
                }
            }
            $combinations = $next;
        }
        if (count($combinations) > 200) {
            throw ValidationException::withMessages(['pilihan' => __('shop::shop.varian.err.too_many', ['max' => 200])]);
        }

        return DB::transaction(function () use ($product, $values, $combinations) {
            $product->attributes()->sync(collect(array_keys($values))->mapWithKeys(fn ($id, $i) => [$id => ['urutan' => $i]])->all());
            $existing = $product->variants()->with('values')->get();
            $byKey = $existing->keyBy(fn (Variant $v) => $this->key($v->values->pluck('id')->all()));
            $template = $existing->first();
            $wanted = [];
            $dibuat = 0;
            foreach ($combinations as $i => $combo) {
                $key = $this->key(array_map(fn (AttributeValue $v) => $v->id, $combo));
                $wanted[$key] = true;
                if ($byKey->has($key)) {
                    $byKey[$key]->forceFill(['urutan' => $i])->save();

                    continue;
                }
                $suffix = implode('-', array_map(fn (AttributeValue $v) => Str::upper(Str::slug($v->nilai)), $combo));
                $variant = $product->variants()->create([
                    'sku' => $this->sku($product->slug.'-'.$suffix, $product),
                    'harga' => $template->harga ?? 0,
                    'harga_coret' => $template?->harga_coret,
                    'harga_modal' => $template?->harga_modal,
                    'berat' => $template->berat ?? 0,
                    'urutan' => $i,
                ]);
                $variant->values()->sync(array_map(fn (AttributeValue $v) => $v->id, $combo));
                $dibuat++;
            }

            $dihapus = $dinonaktifkan = 0;
            foreach ($existing as $variant) {
                if (isset($wanted[$this->key($variant->values->pluck('id')->all())])) {
                    continue;
                }
                if ($variant->movements()->exists()) {
                    $variant->forceFill(['aktif' => false])->save();
                    $dinonaktifkan++;
                } else {
                    $variant->delete();
                    $dihapus++;
                }
            }

            return compact('dibuat', 'dihapus', 'dinonaktifkan');
        });
    }

    /** @param  list<int|string>  $ids */
    private function key(array $ids): string
    {
        $ids = array_map('intval', $ids);
        sort($ids);

        return implode(',', $ids);
    }

    /** Given SKU (upper-cased) or one made from the slug, unique across variants. */
    private function sku(mixed $wanted, Product $product): string
    {
        $base = Str::upper(trim(is_string($wanted) && trim($wanted) !== '' ? $wanted : $product->slug));
        $base = mb_substr((string) preg_replace('/[^A-Z0-9._-]+/', '-', $base), 0, 56);
        $sku = $base;
        for ($n = 2; Variant::query()->where('sku', $sku)->exists(); $n++) {
            $sku = $base.'-'.$n;
        }

        return $sku;
    }
}
