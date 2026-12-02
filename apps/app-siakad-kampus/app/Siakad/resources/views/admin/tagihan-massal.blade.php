<x-dk::layouts.admin :title="__('siakad::siakad.keuangan.bulk')" :description="__('siakad::siakad.keuangan.bulk_description')"
                     :breadcrumbs="[__('siakad::siakad.menu.keuangan') => null, __('siakad::siakad.keuangan.bills') => route('dk.siakad.admin.keuangan.tagihan'), __('siakad::siakad.keuangan.bulk') => null]">
    @livewire('siakad-tagihan-massal')
</x-dk::layouts.admin>
