<x-dk::layouts.admin :title="__('dk::menu.dashboard')">
    <x-dk::card>
        <x-dk::empty-state icon="layout-dashboard" :title="__('dk::ui.dashboard_welcome').(auth()->user()?->name ? ', '.auth()->user()->name : '')" :description="__('dk::ui.dashboard_empty')" />
    </x-dk::card>
</x-dk::layouts.admin>
