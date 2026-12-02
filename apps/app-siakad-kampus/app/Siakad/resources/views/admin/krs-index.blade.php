<x-dk::layouts.admin :title="__('siakad::siakad.krs.title')" :description="__('siakad::siakad.krs.description')"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, __('siakad::siakad.krs.title') => null]">
    @livewire('siakad-krs-table')
</x-dk::layouts.admin>
