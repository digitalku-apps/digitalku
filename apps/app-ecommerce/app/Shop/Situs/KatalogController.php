<?php

declare(strict_types=1);

namespace App\Shop\Situs;

use App\Shop\Katalog\Models\Brand;
use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use App\Shop\Wishlist\Http\WishlistController;
use Digitalku\Core\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Public catalog (theme pages "products" and "product"): search, category
 * pages (with sub-categories), brand and price filters, sorting; product
 * pages with variants, related products and Product structured data.
 */
class KatalogController
{
    public const URUT = ['terbaru', 'termurah', 'termahal', 'nama'];

    public function index(Request $request): View
    {
        $kategori = null;
        if (($slug = $request->route('slug')) !== null) {
            $kategori = Category::query()->where('aktif', true)->where('slug', (string) $slug)->firstOrFail();
        }
        $f = [
            'q' => mb_substr(trim((string) $request->query('q', '')), 0, 100),
            'merek' => (string) $request->query('merek', ''),
            'min' => max(0, (int) $request->query('min', 0)),
            'max' => max(0, (int) $request->query('max', 0)),
            'urut' => in_array($request->query('urut'), self::URUT, true) ? (string) $request->query('urut') : 'terbaru',
            'tersedia' => $request->boolean('tersedia'),
        ];

        $q = Product::query()->terbit()->with(['variants', 'brand'])->withMin(['variants as harga_min' => fn ($v) => $v->where('aktif', true)], 'harga')
            ->when($f['q'] !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w->namaMirip($f['q'])
                ->orWhereHas('variants', fn (Builder $v) => $v->where('sku', $f['q'])->orWhere('barcode', $f['q']))))
            ->when($kategori !== null, fn (Builder $b) => $b->whereHas('categories', fn (Builder $c) => $c->whereIn('shop_categories.id', self::turunan($kategori))))
            ->when($f['merek'] !== '', fn (Builder $b) => $b->whereHas('brand', fn (Builder $m) => $m->where('slug', $f['merek'])))
            ->when($f['min'] > 0 || $f['max'] > 0, fn (Builder $b) => $b->whereHas('variants', fn (Builder $v) => $v->where('aktif', true)
                ->when($f['min'] > 0, fn ($w) => $w->where('harga', '>=', $f['min']))->when($f['max'] > 0, fn ($w) => $w->where('harga', '<=', $f['max']))))
            ->when($f['tersedia'], fn (Builder $b) => $b->whereHas('variants', fn (Builder $v) => $v->where('aktif', true)
                ->where(fn ($w) => $w->where('kelola_stok', false)->orWhere('izinkan_habis', true)->orWhere('stok', '>', 0))));
        match ($f['urut']) {
            'termurah' => $q->orderBy('harga_min')->orderByDesc('id'),
            'termahal' => $q->orderByDesc('harga_min')->orderByDesc('id'),
            'nama' => $q->orderBy('slug'),
            default => $q->latest('id'),
        };
        /** @var LengthAwarePaginator<int, Product> $hasil */
        $hasil = $q->paginate(24)->withQueryString();

        $judul = $kategori !== null ? (string) $kategori->getTranslation('nama', app()->getLocale())
            : ($f['q'] !== '' ? __('shop::shop.situs.hasil_cari', ['q' => $f['q']]) : __('shop::shop.situs.produk'));
        page_meta()->title($judul);
        if ($kategori !== null) {
            page_meta()->description(Str::limit(strip_tags((string) $kategori->getTranslation('deskripsi', app()->getLocale())), 160) ?: null)->image($kategori->gambarUrl());
        }
        $aksi = $kategori !== null ? Etalase::kategoriUrl($kategori) : Url::to('produk');

        return view('theme::pages.products', [
            'title' => $judul,
            'judul' => $judul,
            'q' => $f['q'],
            'filter' => $f,
            'aksi' => $aksi,
            'kategori' => $kategori !== null ? [
                'nama' => $judul, 'url' => $aksi, 'gambar' => $kategori->gambarUrl(),
                'deskripsi' => new HtmlString(HtmlSanitizer::clean((string) $kategori->getTranslation('deskripsi', app()->getLocale()))),
                'induk' => $kategori->parent !== null ? ['nama' => (string) $kategori->parent->getTranslation('nama', app()->getLocale()), 'url' => Etalase::kategoriUrl($kategori->parent)] : null,
                'anak' => $kategori->children()->where('aktif', true)->orderBy('urutan')->get()->map(fn (Category $a) => ['nama' => (string) $a->getTranslation('nama', app()->getLocale()), 'url' => Etalase::kategoriUrl($a)])->values()->all(),
            ] : null,
            'opsi' => [
                'merek' => Brand::query()->whereHas('products', fn (Builder $p) => $p->terbit())->orderBy('nama')->get(['nama', 'slug'])->map(fn (Brand $b) => ['slug' => $b->slug, 'nama' => $b->nama])->all(),
                'urut' => collect(self::URUT)->mapWithKeys(fn (string $u) => [$u => __('shop::shop.situs.urut_'.$u)])->all(),
            ],
            'produk' => Etalase::kartuSemua($hasil->getCollection()),
            'jumlah' => $hasil->total(),
            'halaman' => [
                'ke' => $hasil->currentPage(), 'dari' => $hasil->lastPage(),
                'sebelum' => $hasil->previousPageUrl(), 'berikut' => $hasil->nextPageUrl(),
            ],
            'paginator' => $hasil,
        ]);
    }

    public function show(Request $request): View
    {
        $product = Product::query()->terbit()->with(['variants.values', 'brand', 'categories'])->where('slug', (string) $request->route('slug'))->firstOrFail();
        $kartu = Etalase::kartu($product);
        $varian = $product->variants->where('aktif', true)->sortBy('urutan');
        $kategori = $product->categories->first();
        $terkait = $kategori !== null
            ? Product::query()->terbit()->with(['variants', 'brand'])->whereKeyNot($product->id)
                ->whereHas('categories', fn (Builder $c) => $c->whereIn('shop_categories.id', $product->categories->pluck('id')))->inRandomOrder()->limit(4)->get()
            : collect();
        $ringkasan = $kartu['ringkasan'] !== '' ? $kartu['ringkasan'] : Str::limit(strip_tags((string) $product->getTranslation('deskripsi', app()->getLocale())), 160);
        page_meta()->title($product->nama())->description($ringkasan !== '' ? $ringkasan : null)->image($product->gambarUrl())->type('product')
            ->with('schema', [self::schema($product, $kartu, $ringkasan)]);

        return view('theme::pages.product', [
            'title' => $product->nama(),
            'produk' => $kartu + [
                'deskripsi' => new HtmlString(HtmlSanitizer::clean((string) $product->getTranslation('deskripsi', app()->getLocale()))), // print with {{ }}
                'galeri' => array_values(array_filter([$product->gambarUrl(), ...$product->galeriUrls()])),
                'digital' => $product->isDigital(),
                'kategori' => $product->categories->map(fn (Category $k) => ['nama' => (string) $k->getTranslation('nama', app()->getLocale()), 'url' => Etalase::kategoriUrl($k)])->values()->all(),
            ],
            'varian' => $varian->map(fn (Variant $v) => [
                'id' => $v->id,
                'label' => $v->label() !== '' ? $v->label() : $product->nama(),
                'sku' => $v->sku,
                'harga' => Rupiah::format($v->harga),
                'harga_coret' => $v->harga_coret !== null && $v->harga_coret > $v->harga ? Rupiah::format($v->harga_coret) : null,
                'tersedia' => $v->available(),
                'stok' => $v->kelola_stok && ! $v->izinkan_habis ? max(0, $v->stok) : null,
            ])->values()->all(),
            'terkait' => Etalase::kartuSemua($terkait),
            'aksi' => Url::to('keranjang.tambah'),
            // Signed-in customers toggle with a POST to "aksi"; guests are sent to "masuk".
            'wishlist' => [
                'aktif' => in_array($product->id, WishlistController::disimpan(), true),
                'aksi' => Pelanggan::current() !== null ? Url::to('akun.wishlist.ubah', ['produk' => $product->id]) : null,
                'masuk' => Url::to('akun.masuk'),
            ],
        ]);
    }

    /** @return list<int> the category and all its sub-categories */
    public static function turunan(Category $k): array
    {
        $semua = Category::query()->get(['id', 'parent_id']);
        $ids = [$k->id];
        do {
            $baru = $semua->whereIn('parent_id', $ids)->pluck('id')->diff($ids)->values()->all();
            $ids = [...$ids, ...$baru];
        } while ($baru !== []);

        return $ids;
    }

    /**
     * schema.org Product with offers (rich results).
     *
     * @param  array<string, mixed>  $kartu
     * @return array<string, mixed>
     */
    private static function schema(Product $p, array $kartu, string $ringkasan): array
    {
        $harga = $p->variants->where('aktif', true)->pluck('harga');

        return array_filter([
            '@type' => 'Product',
            'name' => $p->nama(),
            'description' => $ringkasan !== '' ? $ringkasan : null,
            'image' => $p->gambarUrl() !== null ? url($p->gambarUrl()) : null,
            'sku' => $p->variants->first()?->sku,
            'brand' => $p->brand !== null ? ['@type' => 'Brand', 'name' => $p->brand->nama] : null,
            'offers' => $harga->isEmpty() ? null : [
                '@type' => 'AggregateOffer', 'priceCurrency' => 'IDR', 'lowPrice' => (int) $harga->min(), 'highPrice' => (int) $harga->max(),
                'offerCount' => $harga->count(), 'url' => $kartu['url'],
                'availability' => $kartu['tersedia'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ], fn ($v) => $v !== null);
    }
}
