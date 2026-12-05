<?php

declare(strict_types=1);

namespace App\Shop\Situs;

use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use Illuminate\Contracts\View\View;

/** Store home page (theme page "home"); themes receive ready-made data (spec 30 §12). */
class TokoController
{
    public function beranda(Etalase $etalase): View
    {
        $produk = fn () => Product::query()->terbit()->with(['variants', 'brand']);
        $kategori = Category::query()->where('aktif', true)->whereNull('parent_id')->orderBy('urutan')->limit(12)->get();

        return view('theme::pages.home', [
            'intro' => __('shop::shop.situs.welcome'),
            'kategori' => $kategori->map(fn (Category $k) => [
                'nama' => (string) $k->getTranslation('nama', app()->getLocale()), 'url' => Etalase::kategoriUrl($k),
                'gambar' => $k->gambarUrl(), 'jumlah' => Product::query()->terbit()->whereHas('categories', fn ($c) => $c->whereIn('shop_categories.id', KatalogController::turunan($k)))->count(), // sub-categories included
            ])->values()->all(),
            'unggulan' => Etalase::kartuSemua($produk()->where('unggulan', true)->latest('id')->limit(8)->get()),
            'terbaru' => Etalase::kartuSemua($produk()->latest('id')->limit(8)->get()),
            'tautan' => ['masuk' => $etalase->toko()['tautan']['masuk'], 'akun' => $etalase->toko()['tautan']['akun'], 'produk' => $etalase->toko()['tautan']['produk']],
        ]);
    }
}
