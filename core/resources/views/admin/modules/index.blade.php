<x-dk::layouts.admin :title="__('dk::menu.modules')" :description="__('dk::modules.intro')"
                     :breadcrumbs="[__('dk::menu.groups.system') => null, __('dk::menu.modules') => null]">
    <livewire:dk-modules-page />
</x-dk::layouts.admin>
