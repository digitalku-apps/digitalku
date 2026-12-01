<x-dk::layouts.admin :title="__('dk::menu.logs')" :description="__('dk::logs.intro', ['days' => (int) setting('system.retention.log_days', 14)])"
                     :breadcrumbs="[__('dk::menu.tools') => null, __('dk::menu.logs') => null]">
    <livewire:dk-log-viewer />
</x-dk::layouts.admin>
