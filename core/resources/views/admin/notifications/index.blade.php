<x-dk::layouts.admin :title="__('dk::ui.notifications')" :breadcrumbs="[__('dk::ui.notifications') => null]">
    <x-slot:actions>
        <x-dk::button variant="outline" icon="settings-2" :href="route('dk.admin.profile').'#notifications'">{{ __('dk::notifications.preferences') }}</x-dk::button>
    </x-slot:actions>
    <livewire:dk-notifications-table />
</x-dk::layouts.admin>
