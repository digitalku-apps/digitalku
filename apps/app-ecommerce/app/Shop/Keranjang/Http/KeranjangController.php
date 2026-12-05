<?php

declare(strict_types=1);

namespace App\Shop\Keranjang\Http;

use App\Shop\Katalog\Models\Variant;
use App\Shop\Keranjang\Baris;
use App\Shop\Keranjang\Keranjang;
use App\Shop\Support\Rupiah;
use App\Shop\Support\Url;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Cart page and changes (theme page "cart"). */
class KeranjangController
{
    public function __construct(private readonly Keranjang $keranjang) {}

    public function index(): View
    {
        $baris = $this->keranjang->baris();

        return view('theme::pages.cart', [
            'title' => __('shop::shop.keranjang.title'),
            'baris' => $baris->map(fn (Baris $b) => self::baris($b))->all(),
            'subtotal' => Rupiah::format(Keranjang::subtotal($baris)),
            'bisaCheckout' => $baris->isNotEmpty() && $baris->every(fn (Baris $b) => $b->masalah() === null),
            'checkout' => Url::to('checkout'),
            'belanja' => Url::to('produk'),
        ]);
    }

    public function tambah(Request $request): RedirectResponse
    {
        $data = $request->validate(['variant_id' => ['required', 'integer'], 'qty' => ['nullable', 'integer', 'min:1', 'max:'.Keranjang::MAX_QTY]]);
        $variant = Variant::query()->with('product')->where('aktif', true)->find((int) $data['variant_id']);
        if ($variant === null || $variant->product->status !== 'terbit') {
            throw ValidationException::withMessages(['variant_id' => __('shop::shop.keranjang.tidak_tersedia')]);
        }
        $qty = (int) ($data['qty'] ?? 1);
        $sudah = $this->keranjang->items()[$variant->id] ?? 0;
        if (! $variant->available($sudah + $qty)) {
            throw ValidationException::withMessages(['qty' => __('shop::shop.keranjang.stok_kurang', ['stok' => max(0, $variant->stok)])]);
        }
        $this->keranjang->tambah($variant->id, $qty);

        return redirect()->to(Url::to('keranjang'))->with('status', __('shop::shop.keranjang.ditambah'));
    }

    public function ubah(Request $request): RedirectResponse
    {
        $data = $request->validate(['qty' => ['required', 'array'], 'qty.*' => ['integer', 'min:0', 'max:'.Keranjang::MAX_QTY]]);
        $items = $this->keranjang->items();
        foreach ($data['qty'] as $variantId => $qty) {
            if (isset($items[(int) $variantId])) {
                $this->keranjang->atur((int) $variantId, (int) $qty);
            }
        }

        return redirect()->to(Url::to('keranjang'))->with('status', __('shop::shop.keranjang.diperbarui'));
    }

    public function hapus(Request $request): RedirectResponse
    {
        $this->keranjang->atur((int) $request->route('variant'), 0);

        return redirect()->to(Url::to('keranjang'));
    }

    /** @return array{variant_id: int, nama: string, varian: string, sku: string, gambar: string|null, url: string, harga: string, qty: int, subtotal: string, masalah: string|null, hapus: string} */
    public static function baris(Baris $b): array
    {
        $v = $b->variant;

        return [
            'variant_id' => $v->id,
            'nama' => $v->product->nama(),
            'varian' => $v->label(),
            'sku' => $v->sku,
            'gambar' => $v->product->gambarUrl(),
            'url' => Url::to('produk.lihat', ['slug' => $v->product->slug]),
            'harga' => Rupiah::format($v->harga),
            'qty' => $b->qty,
            'subtotal' => Rupiah::format($b->subtotal()),
            'masalah' => $b->masalah(),
            'hapus' => Url::to('keranjang.hapus', ['variant' => $v->id]),
        ];
    }
}
