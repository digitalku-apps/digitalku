<x-dk::layouts.admin :title="__('dk::menu.audit')" :description="($days = (int) setting('system.retention.audit_days', 365)) > 0 ? __('dk::audit.intro', ['days' => $days]) : __('dk::audit.intro_forever')"
                     :breadcrumbs="[__('dk::menu.tools') => null, __('dk::menu.audit') => null]">
    <livewire:dk-audit-table />

    <x-slot:drawers>
        <livewire:dk-audit-detail />
    </x-slot:drawers>
</x-dk::layouts.admin>
