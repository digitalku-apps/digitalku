<x-dk::layouts.admin :title="__('siakad::siakad.keuangan.report.title')" :description="__('siakad::siakad.keuangan.report.description')"
                     :breadcrumbs="[__('siakad::siakad.menu.keuangan') => null, __('siakad::siakad.keuangan.report.title') => null]">
    <div class="space-y-6">
        @livewire('siakad-ringkasan-penerimaan')
        @livewire('siakad-penerimaan-table')
    </div>
</x-dk::layouts.admin>
