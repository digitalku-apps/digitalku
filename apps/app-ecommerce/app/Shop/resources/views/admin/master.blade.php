{{-- Generic catalog page: table + create/edit drawer. $master = produk | kategori | merek | atribut --}}
@php($t = fn (string $k) => __("shop::shop.{$master}.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('shop::shop.menu.group_katalog') => null, $t('title') => null]">
    @can("shop.{$master}.create")
        <x-slot:actions>
            <x-dk::button icon="plus" @click="dk.drawer.open('shop-{{ $master }}-form')" data-help="{{ $t('help.create') }}" data-shop-create>{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <div data-help="{{ $t('help.table') }}">
        @livewire("shop-{$master}-table")
    </div>

    <x-slot:drawers>
        @canany(["shop.{$master}.create", "shop.{$master}.update"])
            @livewire("shop-{$master}-form")
        @endcanany
    </x-slot:drawers>
</x-dk::layouts.admin>
