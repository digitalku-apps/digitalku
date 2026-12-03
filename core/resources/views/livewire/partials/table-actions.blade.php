{{-- Row actions: up to 3 as icon buttons; more than 3 go into one menu (hamburger) so rows stay tidy. --}}
@php
    $allowed = array_values(array_filter($actions, fn ($action) => $action->allowed($row)));
    $asMenu = count($allowed) > 3;
    $idJs = Js::from($id);
@endphp
@if ($asMenu)
    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="inline-block" data-row-menu>
        <button type="button" x-ref="trigger" @click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                class="inline-flex size-9 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 hover:text-gray-900 md:size-8 dark:hover:bg-gray-800 dark:hover:text-gray-100"
                title="{{ __('dk::ui.table.actions') }}" aria-label="{{ __('dk::ui.table.actions') }}">
            <x-dk::icon name="menu" class="size-4" />
        </button>
        <div x-cloak x-show="open" x-anchor.fixed.bottom-end.offset.4="$refs.trigger" @click.outside="open = false" @click="open = false" role="menu"
             class="z-50 w-52 rounded-md border border-gray-200 bg-white py-1 text-start shadow-lg dark:border-gray-800 dark:bg-gray-900">
            @foreach ([...array_filter($allowed, fn ($a) => ! $a->isDanger()), ...array_filter($allowed, fn ($a) => $a->isDanger())] as $action)
                @php
                    $label = $action->getLabel();
                    $nameJs = Js::from($action->name);
                @endphp
                @if ($url = $action->urlFor($row))
                    <x-dk::dropdown.item :href="$url" :icon="$action->getIcon() ?? 'arrow-right'" :danger="$action->isDanger()">{{ $label }}</x-dk::dropdown.item>
                @elseif ($action->getDrawer())
                    <x-dk::dropdown.item :icon="$action->getIcon() ?? 'pencil'" :danger="$action->isDanger()"
                        @click="$dispatch('dk-drawer-open', { name: {{ Js::from($action->getDrawer()) }}, params: { id: {{ $idJs }} } })">{{ $label }}</x-dk::dropdown.item>
                @elseif ($action->hasHandler())
                    @if ($action->getConfirm())
                        <x-dk::dropdown.item :icon="$action->getIcon() ?? 'zap'" :danger="$action->isDanger()"
                            @click="dk.confirm({ message: {{ Js::from($action->getConfirm()) }}, danger: {{ $action->isDanger() ? 'true' : 'false' }} }).then(ok => ok && $wire.runAction({{ $nameJs }}, {{ $idJs }}))">{{ $label }}</x-dk::dropdown.item>
                    @else
                        <x-dk::dropdown.item :icon="$action->getIcon() ?? 'zap'" :danger="$action->isDanger()" wire:click="runAction({{ $nameJs }}, {{ $idJs }})">{{ $label }}</x-dk::dropdown.item>
                    @endif
                @endif
            @endforeach
        </div>
    </div>
@else
    @foreach ($allowed as $action)
        @php
            $classes = 'inline-flex size-9 items-center justify-center rounded-md md:size-8 '.($action->isDanger()
                ? 'text-danger-600 hover:bg-danger-50 dark:hover:bg-danger-950'
                : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-gray-100');
            $label = $action->getLabel();
            $nameJs = Js::from($action->name);
        @endphp
        @if ($url = $action->urlFor($row))
            <a href="{{ $url }}" class="{{ $classes }}" title="{{ $label }}" aria-label="{{ $label }}"><x-dk::icon :name="$action->getIcon() ?? 'arrow-right'" class="size-4" /></a>
        @elseif ($action->getDrawer())
            <button type="button" class="{{ $classes }}" title="{{ $label }}" aria-label="{{ $label }}"
                    @click="$dispatch('dk-drawer-open', { name: {{ Js::from($action->getDrawer()) }}, params: { id: {{ $idJs }} } })">
                <x-dk::icon :name="$action->getIcon() ?? 'pencil'" class="size-4" />
            </button>
        @elseif ($action->hasHandler())
            <button type="button" class="{{ $classes }}" title="{{ $label }}" aria-label="{{ $label }}"
                    @if ($action->getConfirm())
                        @click="dk.confirm({ message: {{ Js::from($action->getConfirm()) }}, danger: {{ $action->isDanger() ? 'true' : 'false' }} }).then(ok => ok && $wire.runAction({{ $nameJs }}, {{ $idJs }}))"
                    @else
                        wire:click="runAction({{ $nameJs }}, {{ $idJs }})"
                    @endif>
                <x-dk::icon :name="$action->getIcon() ?? 'zap'" class="size-4" />
            </button>
        @endif
    @endforeach
@endif
