<?php

declare(strict_types=1);

namespace App\Shop\Wishlist\Http;

use App\Shop\Katalog\Models\Product;
use App\Shop\Pelanggan\Http\AkunController;
use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Situs\Etalase;
use App\Shop\Support\Url;
use App\Shop\Wishlist\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Customer wishlist (spec 30 §6): save published products for later. */
final class WishlistController
{
    public function index(): View
    {
        $c = $this->customer();
        $produk = Product::query()->terbit()->with(['variants', 'brand'])
            ->whereIn('id', Wishlist::query()->where('customer_id', $c->id)->select('product_id'))->get();
        $urutan = Wishlist::query()->where('customer_id', $c->id)->orderByDesc('id')->pluck('product_id')->flip();

        return view('theme::pages.account-wishlist', [
            'title' => __('shop::shop.akun.menu.wishlist'),
            'menuAkun' => AkunController::menu('akun.wishlist'),
            'produk' => collect(Etalase::kartuSemua($produk->sortBy(fn (Product $p) => $urutan[$p->id] ?? 0)->values()))
                ->map(fn (array $k) => $k + ['hapus' => Url::to('akun.wishlist.ubah', ['produk' => $k['id']])])->all(),
            'belanja' => Url::to('produk'),
        ]);
    }

    /** POST: add the product, or remove it when it is already saved. */
    public function ubah(int $produk): RedirectResponse
    {
        $c = $this->customer();
        $p = Product::query()->terbit()->findOrFail($produk);
        $ada = Wishlist::query()->where('customer_id', $c->id)->where('product_id', $p->id)->first();
        if ($ada !== null) {
            $ada->delete();
        } else {
            Wishlist::query()->createOrFirst(['customer_id' => $c->id, 'product_id' => $p->id]);
        }

        return back()->with('status', __($ada !== null ? 'shop::shop.wishlist.dihapus' : 'shop::shop.wishlist.disimpan', ['produk' => $p->nama()]));
    }

    /** @return list<int> product ids saved by the signed-in customer */
    public static function disimpan(): array
    {
        $c = Pelanggan::current();

        return $c === null ? [] : Wishlist::query()->where('customer_id', $c->id)->pluck('product_id')->map(fn ($id) => (int) $id)->all();
    }

    private function customer(): Customer
    {
        $c = Pelanggan::current();
        abort_if($c === null, 403);

        return $c;
    }
}
