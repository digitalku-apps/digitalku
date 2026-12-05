<?php

declare(strict_types=1);

namespace App\Shop\Situs;

use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Keranjang\Keranjang;
use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use App\Shop\Wishlist\Models\Wishlist;
use Illuminate\Support\Collection;

/**
 * Ready-made data for store themes (spec 30 §12): the shared `$toko` array
 * every page gets, and product cards. Themes never query the database.
 */
class Etalase
{
    /** @var array<string, mixed>|null */
    private ?array $toko = null;

    /**
     * Shared store data for every theme page (computed once per request).
     *
     * @return array{nama: string, tautan: array<string, string>, keranjang: int, pelanggan: string|null, wishlist: int, kategori: list<array<string, mixed>>, whatsapp: string|null, whatsapp_url: string|null}
     */
    public function toko(): array
    {
        if ($this->toko !== null) {
            return $this->toko;
        }
        $c = Pelanggan::current();
        $wa = trim((string) setting('toko.kontak.whatsapp', ''));
        $waDigits = preg_replace('/\D/', '', $wa) ?? '';
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62'.substr($waDigits, 1);
        }

        return $this->toko = [
            'nama' => (string) setting('general.identity.name', config('app.name')),
            'tautan' => [
                'beranda' => Url::to('home'),
                'produk' => Url::to('produk'),
                'cari' => Url::to('produk'),
                'keranjang' => Url::to('keranjang'),
                'akun' => Url::to('akun'),
                'pesanan' => Url::to('akun.pesanan'),
                'masuk' => Url::to('akun.masuk'),
                'daftar' => Url::to('akun.daftar'),
                'keluar' => Url::to('akun.keluar'),
                'cek_pesanan' => Url::to('pesanan.cek'),
                'wishlist' => Url::to('akun.wishlist'),
                'unduhan' => Url::to('akun.unduhan'),
            ],
            'keranjang' => app(Keranjang::class)->jumlah(),
            'pelanggan' => $c?->nama,
            'wishlist' => $c !== null ? Wishlist::query()->where('customer_id', $c->id)->count() : 0,
            'kategori' => $this->kategoriMenu(),
            'whatsapp' => $wa !== '' ? $wa : null,
            'whatsapp_url' => $waDigits !== '' ? 'https://wa.me/'.$waDigits : null,
        ];
    }

    /** @return list<array{nama: string, url: string, gambar: string|null, anak: list<array{nama: string, url: string}>}> active top-level categories with their children */
    public function kategoriMenu(): array
    {
        $semua = Category::query()->where('aktif', true)->orderBy('urutan')->get();

        return $semua->whereNull('parent_id')->map(fn (Category $k) => [
            'nama' => (string) $k->getTranslation('nama', app()->getLocale()),
            'url' => self::kategoriUrl($k),
            'gambar' => $k->gambarUrl(),
            'anak' => $semua->where('parent_id', $k->id)->map(fn (Category $a) => ['nama' => (string) $a->getTranslation('nama', app()->getLocale()), 'url' => self::kategoriUrl($a)])->values()->all(),
        ])->values()->all();
    }

    public static function kategoriUrl(Category $k): string
    {
        return Url::to('kategori', ['slug' => $k->slug]);
    }

    /**
     * @param  Collection<int, Product>  $produk
     * @return list<array<string, mixed>>
     */
    public static function kartuSemua(Collection $produk): array
    {
        return $produk->map(fn (Product $p) => self::kartu($p))->values()->all();
    }

    /**
     * Product card. Needs `variants` loaded (and `brand` for the brand name).
     *
     * @return array{id: int, nama: string, ringkasan: string, url: string, gambar: string|null, harga: string, harga_coret: string|null, diskon: int|null, tersedia: bool, unggulan: bool, merek: string|null}
     */
    public static function kartu(Product $p): array
    {
        $aktif = $p->variants->where('aktif', true);
        /** @var Variant|null $termurah */
        $termurah = $aktif->sortBy('harga')->first();
        $coret = $termurah !== null && $termurah->harga_coret !== null && $termurah->harga_coret > $termurah->harga ? $termurah->harga_coret : null;

        return [
            'id' => $p->id,
            'nama' => $p->nama(),
            'ringkasan' => (string) $p->getTranslation('ringkasan', app()->getLocale()),
            'url' => Url::to('produk.lihat', ['slug' => $p->slug]),
            'gambar' => $p->gambarUrl(),
            'harga' => $p->hargaLabel(),
            'harga_coret' => $coret !== null ? Rupiah::format($coret) : null,
            'diskon' => $coret !== null ? (int) round(($coret - $termurah->harga) / $coret * 100) : null,
            'tersedia' => $aktif->contains(fn (Variant $v) => $v->available()),
            'unggulan' => $p->unggulan,
            'merek' => $p->relationLoaded('brand') ? $p->brand?->nama : null,
        ];
    }
}
