<x-dk::layouts.admin :title="__('siakad::siakad.keuangan.verify_title')" :description="__('siakad::siakad.keuangan.verify_description')"
                     :breadcrumbs="[__('siakad::siakad.menu.keuangan') => null, __('siakad::siakad.keuangan.verify_title') => null]">
    @livewire('siakad-pembayaran-table')
</x-dk::layouts.admin>
