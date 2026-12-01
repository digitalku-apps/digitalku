@can('core.audit.export')
    <x-dk::button variant="outline" size="sm" icon="download" wire:click="export" wire:loading.attr="disabled" wire:target="export">
        <span class="hidden sm:inline">{{ __('dk::audit.export') }}</span>
    </x-dk::button>
@endcan
