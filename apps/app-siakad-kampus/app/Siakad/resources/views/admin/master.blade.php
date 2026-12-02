{{-- Generic master page: table + create/edit drawer. $master = fakultas | prodi | semester | ruang --}}
@php $t = fn (string $k) => __("siakad::siakad.{$master}.{$k}"); @endphp
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, __('siakad::siakad.menu.master') => null, $t('title') => null]">
    @can("siakad.{$master}.create")
        <x-slot:actions>
            <x-dk::button icon="plus" @click="dk.drawer.open('siakad-{{ $master }}-form')">{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    @livewire("siakad-{$master}-table")

    <x-slot:drawers>
        @canany(["siakad.{$master}.create", "siakad.{$master}.update"])
            @livewire("siakad-{$master}-form")
        @endcanany
    </x-slot:drawers>
</x-dk::layouts.admin>
