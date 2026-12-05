@php($t = fn (string $k) => __('shop::shop.stok.'.$k))
<x-dk::layouts.admin :title="$t('riwayat_title')" :description="$t('riwayat_description')"
                     :breadcrumbs="[__('shop::shop.menu.group_katalog') => null, $t('title') => route('dk.shop.admin.stok'), $t('riwayat_title') => null]">
    <div data-help="{{ $t('help.riwayat') }}">
        @livewire('shop-mutasi-table')
    </div>
</x-dk::layouts.admin>
