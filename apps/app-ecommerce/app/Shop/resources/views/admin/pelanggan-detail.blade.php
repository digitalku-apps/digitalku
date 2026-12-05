@php($t = fn (string $k) => __("shop::shop.pelanggan.{$k}"))
<x-dk::layouts.admin :title="$customer->nama" :description="$customer->email"
                     :breadcrumbs="[__('shop::shop.menu.group_toko') => null, $t('title') => route('dk.shop.admin.pelanggan'), $customer->nama => null]">
    @livewire('shop-pelanggan-detail', ['customerId' => $customer->id])
</x-dk::layouts.admin>
