@php($t = fn (string $k) => __("shop::shop.pesanan.{$k}"))
<x-dk::layouts.admin :title="$order->nomor" :description="$order->nama.' · '.$order->created_at->copy()->timezone((string) setting('general.regional.timezone', config('app.timezone')))->translatedFormat('j F Y H:i')"
                     :breadcrumbs="[__('shop::shop.menu.group_toko') => null, $t('title') => route('dk.shop.admin.pesanan'), $order->nomor => null]">
    <x-slot:actions>
        <x-dk::button icon="file-down" variant="outline" :href="route('dk.shop.admin.pesanan.invoice', $order->id)" data-shop-invoice>{{ $t('unduh_invoice') }}</x-dk::button>
    </x-slot:actions>

    @livewire('shop-pesanan-detail', ['orderId' => $order->id])
</x-dk::layouts.admin>
