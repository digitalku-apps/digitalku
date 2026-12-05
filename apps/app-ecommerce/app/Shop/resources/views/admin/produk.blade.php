@php($t = fn (string $k) => __('shop::shop.produk.'.$k))
<x-dk::layouts.admin :title="$product->nama()" :description="$t('tipe_'.$product->tipe)"
                     :breadcrumbs="[__('shop::shop.menu.group_katalog') => null, $t('title') => route('dk.shop.admin.produk'), $product->nama() => null]">
    @can('shop.produk.update')
        <x-slot:actions>
            <x-dk::button icon="pencil" variant="outline" data-shop-edit-produk data-help="{{ $t('help.edit') }}"
                          @click="$dispatch('dk-drawer-open', { name: 'shop-produk-form', params: { id: {{ $product->id }} } })">{{ $t('edit') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    @livewire('shop-produk-detail', ['productId' => $product->id])

    <x-slot:drawers>
        @can('shop.produk.update')
            @livewire('shop-produk-form')
            @livewire('shop-varian-form')
        @endcan
        @can('shop.stok.update')
            @livewire('shop-stok-form')
        @endcan
    </x-slot:drawers>
</x-dk::layouts.admin>
