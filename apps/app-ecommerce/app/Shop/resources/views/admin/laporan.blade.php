@php($t = fn (string $k) => __("shop::shop.laporan.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('shop::shop.menu.group_laporan') => null, $t('title') => null]">
    @livewire('shop-laporan')
</x-dk::layouts.admin>
