@php
    $t = fn (string $k, array $r = []) => __('shop::shop.produk.'.$k, $r);
    $v = fn (string $k, array $r = []) => __('shop::shop.varian.'.$k, $r);
    $rp = fn ($n) => \App\Shop\Support\Rupiah::format($n);
    $stok = $product->stokTotal();
    $statusVariant = ['terbit' => 'success', 'draf' => 'warning', 'arsip' => 'danger'][$product->status];
@endphp
<div class="space-y-6" data-shop-produk="{{ $product->id }}">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-help="{{ $t('help.summary') }}">
        <x-dk::stat-card variant="primary" :label="$t('harga')" :value="$product->hargaLabel()" icon="tag" />
        <x-dk::stat-card variant="info" :label="$t('stok')" :value="$stok ?? '∞'" icon="warehouse" />
        <x-dk::stat-card variant="secondary" :label="$v('jumlah')" :value="$product->variants->where('aktif', true)->count()" icon="layers" />
        <x-dk::stat-card :variant="$statusVariant" :label="$t('status')" :value="$t('status_'.$product->status)" icon="eye" />
    </div>

    <x-dk::card :title="$t('info')">
        <dl class="grid gap-2 text-sm sm:grid-cols-2">
            <div><dt class="inline text-gray-500">{{ $t('kategori') }}:</dt> <dd class="inline">{{ $product->categories->map(fn ($c) => $c->path())->implode(', ') ?: '—' }}</dd></div>
            <div><dt class="inline text-gray-500">{{ $t('merek') }}:</dt> <dd class="inline">{{ $product->brand?->nama ?? '—' }}</dd></div>
            <div><dt class="inline text-gray-500">{{ __('shop::shop.kategori.slug') }}:</dt> <dd class="inline font-mono text-xs">{{ $product->slug }}</dd></div>
            <div><dt class="inline text-gray-500">{{ $t('unggulan') }}:</dt> <dd class="inline">{{ $product->unggulan ? __('shop::shop.ya') : __('shop::shop.tidak') }}</dd></div>
            @if ($product->getTranslation('ringkasan', app()->getLocale()))
                <div class="sm:col-span-2"><dt class="inline text-gray-500">{{ $t('ringkasan') }}:</dt> <dd class="inline">{{ $product->getTranslation('ringkasan', app()->getLocale()) }}</dd></div>
            @endif
        </dl>
    </x-dk::card>

    @if ($product->isVariable() && $canUpdate)
        <x-dk::card :title="$v('setup')" data-help="{{ $v('help.setup') }}" data-shop-varian-setup>
            @if ($atribut->isEmpty())
                <p class="text-sm text-gray-500">{{ $v('no_attributes') }}
                    @can('shop.atribut.view')<a href="{{ route('dk.shop.admin.atribut') }}" class="text-primary-600 hover:underline">{{ __('shop::shop.menu.atribut') }}</a>@endcan
                </p>
            @else
                <p class="mb-4 text-sm text-gray-500">{{ $v('setup_hint') }}</p>
                <div class="space-y-4">
                    @foreach ($atribut as $attribute)
                        <fieldset>
                            <legend class="mb-2 text-sm font-medium">{{ $attribute->getTranslation('nama', app()->getLocale()) }}</legend>
                            <div class="flex flex-wrap gap-x-5 gap-y-2">
                                @foreach ($attribute->values as $value)
                                    <label class="inline-flex items-center gap-2 text-sm">
                                        <input type="checkbox" class="rounded border-gray-300" value="{{ $value->id }}" wire:model="pilihan.{{ $attribute->id }}" data-shop-value="{{ $value->id }}">
                                        {{ $value->nilai }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
                @error('pilihan')<p class="mt-2 text-sm text-danger-600">{{ $message }}</p>@enderror
                <div class="mt-4"><x-dk::button icon="wand-sparkles" wire:click="aturVarian" wire:loading.attr="disabled" data-shop-generate>{{ $v('generate') }}</x-dk::button></div>
            @endif
        </x-dk::card>
    @endif

    <x-dk::card :title="$v('title')" data-help="{{ $v('help.list') }}">
        @if ($product->variants->isEmpty())
            <p class="text-sm text-gray-500">{{ $v('empty') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-shop-variants>
                    <thead class="text-start text-xs text-gray-500">
                        <tr>
                            <th class="py-2 text-start font-medium">{{ $t('sku') }}</th>
                            @if ($product->isVariable())<th class="py-2 text-start font-medium">{{ $v('kombinasi') }}</th>@endif
                            <th class="py-2 text-end font-medium">{{ $t('harga') }}</th>
                            <th class="py-2 text-end font-medium">{{ $t('stok') }}</th>
                            <th class="py-2 text-center font-medium">{{ __('shop::shop.aktif') }}</th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($product->variants as $variant)
                            <tr class="border-t border-gray-100 dark:border-gray-800" data-shop-variant="{{ $variant->sku }}">
                                <td class="py-2 font-mono text-xs">{{ $variant->sku }}@if ($variant->barcode)<br><span class="text-gray-500">{{ $variant->barcode }}</span>@endif</td>
                                @if ($product->isVariable())<td class="py-2">{{ $variant->label() }}</td>@endif
                                <td class="py-2 text-end tabular-nums">
                                    @if ($variant->harga_coret)<span class="text-xs text-gray-400 line-through">{{ $rp($variant->harga_coret) }}</span><br>@endif
                                    {{ $rp($variant->harga) }}
                                </td>
                                <td class="py-2 text-end tabular-nums" data-shop-stok>{{ $variant->kelola_stok ? $variant->stok : '∞' }}</td>
                                <td class="py-2 text-center">@if ($variant->aktif)<x-dk::icon name="check" class="inline size-4 text-success-600" />@else<x-dk::icon name="minus" class="inline size-4 text-gray-400" />@endif</td>
                                <td class="py-2 text-end whitespace-nowrap">
                                    @if ($canUpdate)
                                        <x-dk::button size="sm" variant="ghost" icon="pencil" data-shop-edit-variant
                                                      @click="$dispatch('dk-drawer-open', { name: 'shop-varian-form', params: { id: {{ $variant->id }} } })">{{ __('dk::ui.form.edit') }}</x-dk::button>
                                    @endif
                                    @if ($canStock && $variant->kelola_stok)
                                        <x-dk::button size="sm" variant="ghost" icon="package-plus" data-shop-stock-variant
                                                      @click="$dispatch('dk-drawer-open', { name: 'shop-stok-form', params: { id: {{ $variant->id }} } })">{{ __('shop::shop.stok.ubah') }}</x-dk::button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dk::card>

    <x-dk::card :title="$t('galeri')" data-help="{{ $t('help.galeri') }}">
        <div class="flex flex-wrap gap-3" data-shop-galeri>
            @if ($product->gambarUrl())
                <figure class="relative">
                    <img src="{{ $product->gambarUrl() }}" alt="" class="size-28 rounded-lg border-2 border-primary-500 object-cover">
                    <figcaption class="mt-1 text-center text-xs text-primary-600">{{ $t('gambar_utama') }}</figcaption>
                </figure>
            @endif
            @foreach ($product->galeri ?? [] as $i => $path)
                @php($url = \App\Shop\Katalog\Models\Media::url(is_string($path) ? $path : null, \App\Shop\Katalog\Models\Product::DISK))
                @if ($url)
                    <figure class="relative" data-shop-galeri-item>
                        <img src="{{ $url }}" alt="" class="size-28 rounded-lg border border-gray-200 object-cover dark:border-gray-700">
                        @if ($canUpdate)
                            <figcaption class="mt-1 flex justify-center gap-1">
                                <button type="button" class="text-xs text-primary-600 hover:underline" wire:click="jadikanUtama({{ $i }})">{{ $t('jadikan_utama') }}</button>
                                <span class="text-gray-300">·</span>
                                <button type="button" class="text-xs text-danger-600 hover:underline" wire:click="hapusGambar({{ $i }})" wire:confirm="{{ __('shop::shop.delete_confirm') }}">{{ __('shop::shop.delete') }}</button>
                            </figcaption>
                        @endif
                    </figure>
                @endif
            @endforeach
            @if (! $product->gambarUrl() && empty($product->galeri))
                <p class="text-sm text-gray-500">{{ $t('galeri_empty') }}</p>
            @endif
        </div>
        @if ($canUpdate)
            <form wire:submit="simpanGaleri" class="mt-4 flex flex-wrap items-center gap-3">
                <input type="file" multiple accept="image/*" wire:model="galeriBaru" class="text-sm file:me-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-primary-700" data-shop-galeri-input>
                <x-dk::button type="submit" size="sm" icon="upload" wire:loading.attr="disabled">{{ $t('galeri_upload') }}</x-dk::button>
                <span wire:loading wire:target="galeriBaru" class="text-xs text-gray-500">{{ __('shop::shop.uploading') }}</span>
            </form>
            @error('galeriBaru')<p class="mt-2 text-sm text-danger-600">{{ $message }}</p>@enderror
            @error('galeriBaru.*')<p class="mt-2 text-sm text-danger-600">{{ $message }}</p>@enderror
        @endif
    </x-dk::card>

    @if ($product->isDigital())
        @php($d = fn (string $k, array $r = []) => __('shop::shop.digital.'.$k, $r))
        <x-dk::card :title="$d('title')" data-help="{{ $d('help') }}" data-shop-digital>
            <p class="mb-4 text-sm text-gray-500">{{ $d('hint') }}</p>
            @if ($product->file_digital)
                <p class="mb-3 text-sm">{{ $d('current') }}: <span class="font-mono text-xs">{{ basename($product->file_digital) }}</span></p>
            @endif
            @if ($canUpdate)
                <form wire:submit="simpanDigital" class="grid gap-4 sm:grid-cols-2">
                    <x-dk::field :label="$d('file')" for="shop-digital-file" :error="$errors->first('fileDigital')" class="sm:col-span-2">
                        <input type="file" id="shop-digital-file" wire:model="fileDigital" class="text-sm file:me-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-primary-700">
                    </x-dk::field>
                    <x-dk::field :label="$d('url')" for="shop-digital-url" :help="$d('url_help')" :error="$errors->first('urlDigital')" class="sm:col-span-2">
                        <x-dk::input id="shop-digital-url" type="url" wire:model="urlDigital" />
                    </x-dk::field>
                    <x-dk::field :label="$d('batas')" for="shop-digital-batas" :help="$d('batas_help')" :error="$errors->first('batasUnduh')">
                        <x-dk::input id="shop-digital-batas" type="number" min="1" wire:model="batasUnduh" />
                    </x-dk::field>
                    <x-dk::field :label="$d('masa')" for="shop-digital-masa" :help="$d('masa_help')" :error="$errors->first('masaUnduh')">
                        <x-dk::input id="shop-digital-masa" type="number" min="1" wire:model="masaUnduh" />
                    </x-dk::field>
                    <div class="sm:col-span-2"><x-dk::button type="submit" icon="save" wire:loading.attr="disabled">{{ __('dk::ui.form.save') }}</x-dk::button></div>
                </form>
            @endif
        </x-dk::card>
    @endif

    @can('shop.stok.view')
        <x-dk::card :title="__('shop::shop.stok.terakhir')">
            @if ($movements->isEmpty())
                <p class="text-sm text-gray-500">{{ __('shop::shop.stok.belum_ada') }}</p>
            @else
                <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800" data-shop-movements>
                    @foreach ($movements as $m)
                        <li class="flex flex-wrap items-center gap-3 py-2">
                            <span class="w-32 text-xs text-gray-500">{{ $m->created_at?->translatedFormat('j M Y H:i') }}</span>
                            <span class="font-mono text-xs">{{ $m->variant?->sku }}</span>
                            <span>{{ __('shop::shop.stok.jenis_'.$m->jenis) }}</span>
                            <span class="tabular-nums {{ $m->jumlah > 0 ? 'text-success-600' : 'text-danger-600' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }}</span>
                            <span class="text-xs text-gray-500">→ {{ $m->stok_setelah }}</span>
                            @if ($m->catatan)<span class="text-xs text-gray-500">· {{ $m->catatan }}</span>@endif
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('dk.shop.admin.stok.riwayat') }}" class="mt-3 inline-block text-sm text-primary-600 hover:underline">{{ __('shop::shop.menu.mutasi') }}</a>
            @endif
        </x-dk::card>
    @endcan
</div>
