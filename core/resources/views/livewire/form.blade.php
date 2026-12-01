<div>
    @if ($drawer)
        <x-dk::drawer :name="$drawer" :title="$title" :size="$drawerSize"
                      x-on:dk-drawer-open.window="if ($event.detail.name === name) $wire.open($event.detail.params ?? {})">
            @include('dk::livewire.form.body')
            <x-slot:footer>
                <x-dk::button variant="ghost" @click="close()">{{ __('dk::ui.cancel') }}</x-dk::button>
                <x-dk::button type="submit" :form="$formId" wire:loading.attr="disabled" wire:target="submit">{{ __('dk::ui.save') }}</x-dk::button>
            </x-slot:footer>
        </x-dk::drawer>
    @else
        <x-dk::card :title="$title">
            @include('dk::livewire.form.body')
            <div class="mt-6 flex justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                <x-dk::button type="submit" :form="$formId" wire:loading.attr="disabled" wire:target="submit">{{ __('dk::ui.save') }}</x-dk::button>
            </div>
        </x-dk::card>
    @endif
</div>
