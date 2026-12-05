{{-- Coupons (spec 30 §10): table + create/edit drawer. --}}
@php($t = fn (string $k) => __("shop::shop.kupon.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('shop::shop.menu.group_toko') => null, $t('title') => null]">
    @can('shop.kupon.create')
        <x-slot:actions>
            <x-dk::button icon="plus" @click="dk.drawer.open('shop-kupon-form')" data-help="{{ $t('help.create') }}" data-shop-create>{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <div data-help="{{ $t('help.table') }}">
        @livewire('shop-kupon-table')
    </div>

    <x-slot:drawers>
        @canany(['shop.kupon.create', 'shop.kupon.update'])
            @livewire('shop-kupon-form')
        @endcanany
    </x-slot:drawers>
</x-dk::layouts.admin>
