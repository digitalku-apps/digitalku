<x-dk::layouts.admin :title="__('dk::menu.users')" :breadcrumbs="[__('dk::menu.groups.system') => null, __('dk::menu.users') => null]">
    @can('core.users.create')
        <x-slot:actions>
            <x-dk::button icon="user-plus" @click="dk.drawer.open('user-form')">{{ __('dk::users.add') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <livewire:dk-users-table />

    <x-slot:drawers>
        @canany(['core.users.create', 'core.users.update'])
            <livewire:dk-user-form />
        @endcanany
        @can('core.users.update')
            <livewire:dk-user-password-form />
        @endcan
    </x-slot:drawers>
</x-dk::layouts.admin>
