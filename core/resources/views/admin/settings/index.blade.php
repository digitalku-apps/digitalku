<x-dk::layouts.admin :title="__('dk::menu.settings')" :description="__('dk::settings.page.intro')"
                     :breadcrumbs="[__('dk::menu.settings') => null]">
    <x-slot:actions>
        <x-dk::button variant="outline" size="sm" icon="upload" @click="dk.drawer.open('settings-import')">{{ __('dk::settings.page.import') }}</x-dk::button>
        <x-dk::button variant="outline" size="sm" icon="download" @click="dk.drawer.open('settings-export')">{{ __('dk::settings.page.export') }}</x-dk::button>
    </x-slot:actions>

    <livewire:dk-settings-page />
</x-dk::layouts.admin>
