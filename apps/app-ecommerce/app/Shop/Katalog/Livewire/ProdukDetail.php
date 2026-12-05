<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Katalog;
use App\Shop\Katalog\Models\Attribute;
use App\Shop\Katalog\Models\Media;
use App\Shop\Katalog\Models\Product;
use App\Shop\Stok\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Product page: variants, gallery, digital file and recent stock movements. */
class ProdukDetail extends Component
{
    use WithFileUploads;

    public const MAX_GALERI = 12;

    #[Locked]
    public int $productId;

    /** @var array<int|string, list<int|string>> attribute id → chosen value ids */
    public array $pilihan = [];

    /** @var list<UploadedFile> */
    public array $galeriBaru = [];

    public mixed $fileDigital = null;

    public string $urlDigital = '';

    public ?int $batasUnduh = null;

    public ?int $masaUnduh = null;

    public function mount(int $productId): void
    {
        abort_unless($this->can('view'), 403);
        $this->productId = $productId;
        $product = $this->product();
        foreach ($product->variants()->with('values')->get() as $variant) {
            foreach ($variant->values as $value) {
                $this->pilihan[$value->attribute_id][] = (string) $value->id;
            }
        }
        $this->pilihan = array_map(fn ($ids) => array_values(array_unique($ids)), $this->pilihan);
        $this->urlDigital = (string) $product->url_digital;
        $this->batasUnduh = $product->batas_unduh;
        $this->masaUnduh = $product->masa_unduh_hari;
    }

    #[On('dk-form-saved')]
    #[On('shop-produk-updated')]
    public function refreshProduct(): void
    {
        // Re-render with fresh data after a drawer saved.
    }

    public function aturVarian(Katalog $katalog): void
    {
        abort_unless($this->can('update'), 403);
        $hasil = $katalog->aturVarian($this->product(), $this->pilihan);
        $this->dispatch('dk-toast', message: __('shop::shop.varian.generated', $hasil), type: 'success');
    }

    public function simpanGaleri(): void
    {
        abort_unless($this->can('update'), 403);
        $this->validate(['galeriBaru' => ['required', 'array', 'max:'.self::MAX_GALERI], 'galeriBaru.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:3072']],
            [], ['galeriBaru' => __('shop::shop.produk.galeri'), 'galeriBaru.*' => __('shop::shop.produk.galeri')]);
        $product = $this->product();
        $galeri = $product->galeri ?? [];
        if (count($galeri) + count($this->galeriBaru) > self::MAX_GALERI) {
            $this->addError('galeriBaru', __('shop::shop.produk.galeri_max', ['max' => self::MAX_GALERI]));

            return;
        }
        foreach ($this->galeriBaru as $file) {
            $galeri[] = $file->store('toko/produk', Product::DISK);
        }
        $product->forceFill(['galeri' => array_values($galeri)])->save();
        $this->galeriBaru = [];
        $this->dispatch('dk-toast', message: __('dk::ui.form.saved'), type: 'success');
    }

    public function hapusGambar(int $index): void
    {
        abort_unless($this->can('update'), 403);
        $product = $this->product();
        $galeri = $product->galeri ?? [];
        if (! array_key_exists($index, $galeri)) {
            return;
        }
        Media::delete(is_string($galeri[$index]) ? $galeri[$index] : null, Product::DISK);
        unset($galeri[$index]);
        $product->forceFill(['galeri' => array_values($galeri)])->save();
    }

    /** Swap a gallery picture with the main picture. */
    public function jadikanUtama(int $index): void
    {
        abort_unless($this->can('update'), 403);
        $product = $this->product();
        $galeri = $product->galeri ?? [];
        if (! array_key_exists($index, $galeri)) {
            return;
        }
        $utama = $product->gambar;
        $product->gambar = is_string($galeri[$index]) ? $galeri[$index] : null;
        if ($utama !== null && $utama !== '') {
            $galeri[$index] = $utama;
        } else {
            unset($galeri[$index]);
        }
        $product->forceFill(['galeri' => array_values($galeri)])->save();
    }

    public function simpanDigital(): void
    {
        abort_unless($this->can('update'), 403);
        $product = $this->product();
        abort_unless($product->isDigital(), 404);
        $this->validate([
            'fileDigital' => ['nullable', 'file', 'max:51200'],
            'urlDigital' => ['nullable', 'url:https,http', 'max:2000'],
            'batasUnduh' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'masaUnduh' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ], [], ['fileDigital' => __('shop::shop.digital.file'), 'urlDigital' => __('shop::shop.digital.url'),
            'batasUnduh' => __('shop::shop.digital.batas'), 'masaUnduh' => __('shop::shop.digital.masa')]);
        if ($this->fileDigital === null && $this->urlDigital === '' && ($product->file_digital === null || $product->file_digital === '')) {
            $this->addError('fileDigital', __('shop::shop.digital.required'));

            return;
        }
        if ($this->fileDigital instanceof UploadedFile) {
            Media::delete($product->file_digital, Product::DIGITAL_DISK);
            $product->file_digital = $this->fileDigital->store('toko/digital', Product::DIGITAL_DISK);
        }
        $product->forceFill(['url_digital' => $this->urlDigital !== '' ? $this->urlDigital : null,
            'batas_unduh' => $this->batasUnduh, 'masa_unduh_hari' => $this->masaUnduh])->save();
        $this->fileDigital = null;
        $this->dispatch('dk-toast', message: __('dk::ui.form.saved'), type: 'success');
    }

    public function render(): View
    {
        $product = $this->product()->load(['variants.values', 'categories', 'brand']);
        $variantIds = $product->variants->pluck('id');

        return view('shop::livewire.produk-detail', [
            'product' => $product,
            'atribut' => $product->isVariable() ? Attribute::query()->with('values')->orderBy('urutan')->get() : collect(),
            'movements' => StockMovement::query()->with(['variant.values', 'user'])->whereIn('variant_id', $variantIds)->latest('id')->limit(10)->get(),
            'canUpdate' => $this->can('update'),
            'canStock' => auth()->user()?->can('shop.stok.update') ?? false,
        ]);
    }

    private function product(): Product
    {
        return Product::query()->findOrFail($this->productId);
    }

    private function can(string $action): bool
    {
        return auth()->user()?->can('shop.produk.'.$action) ?? false;
    }
}
