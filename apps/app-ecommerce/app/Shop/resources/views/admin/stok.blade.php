@php($t = fn (string $k) => __('shop::shop.stok.'.$k))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('shop::shop.menu.group_katalog') => null, $t('title') => null]">
    <x-slot:actions>
        <x-dk::button icon="history" variant="outline" :href="route('dk.shop.admin.stok.riwayat')">{{ __('shop::shop.menu.mutasi') }}</x-dk::button>
    </x-slot:actions>

    <div data-help="{{ $t('help.table') }}">
        @livewire('shop-stok-table')
    </div>

    <x-slot:drawers>
        @can('shop.stok.update')
            @livewire('shop-stok-form')
        @endcan
    </x-slot:drawers>
</x-dk::layouts.admin>
