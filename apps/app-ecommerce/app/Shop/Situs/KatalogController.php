<?php

declare(strict_types=1);

namespace App\Shop\Situs;

use App\Shop\Katalog\Models\Product;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use Digitalku\Core\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

/**
 * Public catalog pages (theme pages "products" and "product"). Minimal for
 * now; categories, search and SEO come with the theme step (spec 30 §12).
 */
class KatalogController
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::query()->terbit()->with('variants')
            ->when($q !== '', fn (Builder $b) => $b->where('nama', 'like', '%'.addcslashes($q, '%_').'%'))
            ->latest('id')->paginate(24)->withQueryString();

        return view('theme::pages.products', [
            'title' => __('shop::shop.situs.produk'),
            'q' => $q,
            'produk' => $products->getCollection()->map(fn (Product $p) => self::kartu($p))->values()->all(),
            'paginator' => $products,
        ]);
    }

    public function show(Request $request): View
    {
        $product = Product::query()->terbit()->with(['variants.values', 'brand'])->where('slug', (string) $request->route('slug'))->firstOrFail();

        return view('theme::pages.product', [
            'title' => $product->nama(),
            'produk' => self::kartu($product) + [
                'deskripsi' => new HtmlString(HtmlSanitizer::clean((string) $product->getTranslation('deskripsi', app()->getLocale()))), // print with {{ }}
                'galeri' => $product->galeriUrls(),
                'merek' => $product->brand?->nama,
                'digital' => $product->isDigital(),
            ],
            'varian' => $product->variants->where('aktif', true)->map(fn (Variant $v) => [
                'id' => $v->id,
                'label' => $v->label() !== '' ? $v->label() : $product->nama(),
                'sku' => $v->sku,
                'harga' => Rupiah::format($v->harga),
                'harga_coret' => $v->harga_coret !== null && $v->harga_coret > $v->harga ? Rupiah::format($v->harga_coret) : null,
                'tersedia' => $v->available(),
                'stok' => $v->kelola_stok && ! $v->izinkan_habis ? max(0, $v->stok) : null,
            ])->values()->all(),
            'aksi' => Url::to('keranjang.tambah'),
        ]);
    }

    /** @return array{id: int, nama: string, ringkasan: string, url: string, gambar: string|null, harga: string, tersedia: bool} */
    public static function kartu(Product $p): array
    {
        return [
            'id' => $p->id,
            'nama' => $p->nama(),
            'ringkasan' => (string) $p->getTranslation('ringkasan', app()->getLocale()),
            'url' => Url::to('produk.lihat', ['slug' => $p->slug]),
            'gambar' => $p->gambarUrl(),
            'harga' => $p->hargaLabel(),
            'tersedia' => $p->variants->contains(fn (Variant $v) => $v->available()),
        ];
    }
}
