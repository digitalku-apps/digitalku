@php $hasFields = $cardDef->fields() !== []; @endphp
<div id="card-{{ $cardDef->key }}" class="scroll-mt-20">
    <x-dk::card :title="$cardDef->label->resolve()" :description="$cardDef->getDescription()">
        @if ($hasFields)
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
        @endif

        @if ($hasFields)
            @include('dk::livewire.form.body')
        @endif
        @if ($cardDef->getView())
            <div @class(['mt-6' => $hasFields])>@include($cardDef->getView(), ['card' => $cardDef, 'category' => $categoryDef, 'state' => $dataState])</div>
        @endif

        @if ($hasFields || $cardDef->actions() !== [])
        <x-slot:footer>
            @foreach ($cardDef->actions() as $name => $action)
                <x-dk::button variant="outline" wire:click="runAction({{ \Illuminate\Support\Js::from($name) }})" wire:loading.attr="disabled" wire:target="runAction">{{ $action['label']->resolve() }}</x-dk::button>
            @endforeach
            @if ($hasFields)
                <x-dk::button type="submit" :form="$formId" wire:loading.attr="disabled" wire:target="submit">{{ __('dk::ui.save') }}</x-dk::button>
            @endif
        </x-slot:footer>
        @endif
    </x-dk::card>
</div>
