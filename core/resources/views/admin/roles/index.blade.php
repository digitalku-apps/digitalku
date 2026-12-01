<x-dk::layouts.admin :title="__('dk::menu.roles')" :description="__('dk::roles.intro')"
                     :breadcrumbs="[__('dk::menu.groups.system') => null, __('dk::menu.roles') => null]">
    @can('core.roles.create')
        <x-slot:actions>
            <x-dk::button icon="plus" @click="dk.drawer.open('role-form')">{{ __('dk::roles.add') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <livewire:dk-roles-table />

    <x-slot:drawers>
        @canany(['core.roles.create', 'core.roles.update'])
            <livewire:dk-role-form />
        @endcanany
    </x-slot:drawers>
</x-dk::layouts.admin>
