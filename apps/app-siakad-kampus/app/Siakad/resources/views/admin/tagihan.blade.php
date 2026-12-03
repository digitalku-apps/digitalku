<x-dk::layouts.admin :title="__('siakad::siakad.keuangan.bills')" :description="__('siakad::siakad.keuangan.bills_description')"
                     :breadcrumbs="[__('siakad::siakad.menu.keuangan') => null, __('siakad::siakad.keuangan.bills') => null]">
    @can('siakad.tagihan.create')
        <x-slot:actions>
            <x-dk::button variant="outline" icon="users" :href="route('dk.siakad.admin.keuangan.massal')" data-siakad-open-bulk data-help="{{ __('siakad::siakad.keuangan.help.bulk') }}">{{ __('siakad::siakad.keuangan.bulk') }}</x-dk::button>
            <x-dk::button icon="plus" @click="dk.drawer.open('siakad-tagihan-manual')" data-siakad-open-manual data-help="{{ __('siakad::siakad.keuangan.help.manual') }}">{{ __('siakad::siakad.keuangan.manual') }}</x-dk::button>
        </x-slot:actions>
    @endcan
    @livewire('siakad-tagihan-table')
    <x-slot:drawers>
        @can('siakad.tagihan.create')
            @livewire('siakad-tagihan-manual')
        @endcan
    </x-slot:drawers>
</x-dk::layouts.admin>
