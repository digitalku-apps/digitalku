<x-dk::layouts.admin :title="__('dk::menu.health')" :description="__('dk::health.intro')"
                     :breadcrumbs="[__('dk::menu.tools') => null, __('dk::menu.health') => null]">
    <livewire:dk-health-page />
</x-dk::layouts.admin>
