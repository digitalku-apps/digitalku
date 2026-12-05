@php($t = fn (string $k) => __("shop::shop.pesanan.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('shop::shop.menu.group_toko') => null, $t('title') => null]">
    <div data-help="{{ $t('help.table') }}">
        @livewire('shop-pesanan-table')
    </div>
</x-dk::layouts.admin>
