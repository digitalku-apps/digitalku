<div id="card-{{ $cardDef->key }}" class="scroll-mt-20">
    <x-dk::card :title="$cardDef->label->resolve()" :description="$cardDef->getDescription()">
        <x-slot:actions>
            <span wire:dirty wire:target="data,uploads" class="text-xs font-medium text-warning-600">{{ __('dk::settings.page.unsaved') }}</span>
            <x-dk::dropdown>
                <x-slot:trigger>
                    <x-dk::button variant="ghost" size="sm" icon="ellipsis-vertical" :aria-label="__('dk::settings.page.more')" />
                </x-slot:trigger>
                <x-dk::dropdown.item icon="rotate-ccw" danger
                    @click="dk.confirm({ title: {{ Js::from(__('dk::settings.page.reset')) }}, message: {{ Js::from(__('dk::settings.page.reset_confirm')) }}, danger: true }).then(ok => ok && $wire.resetToDefault())">
                    {{ __('dk::settings.page.reset') }}
                </x-dk::dropdown.item>
            </x-dk::dropdown>
        </x-slot:actions>

        @include('dk::livewire.form.body')

        <x-slot:footer>
            @foreach ($cardDef->actions() as $name => $action)
                <x-dk::button variant="outline" wire:click="runAction(@js($name))" wire:loading.attr="disabled" wire:target="runAction">{{ $action['label']->resolve() }}</x-dk::button>
            @endforeach
            <x-dk::button type="submit" :form="$formId" wire:loading.attr="disabled" wire:target="submit">{{ __('dk::ui.save') }}</x-dk::button>
        </x-slot:footer>
    </x-dk::card>
</div>
