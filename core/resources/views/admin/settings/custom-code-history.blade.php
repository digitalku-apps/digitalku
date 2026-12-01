<div class="space-y-3">
    <x-dk::alert variant="warning" icon="triangle-alert">{{ __('dk::theme.custom_code.warning') }}</x-dk::alert>
    <x-dk::button variant="outline" size="sm" icon="history" @click="dk.drawer.open('custom-code-history')">{{ __('dk::theme.custom_code.history') }}</x-dk::button>
    <livewire:dk-custom-code-history />
</div>
