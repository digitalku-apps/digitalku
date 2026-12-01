@foreach ($actions as $action)
    @continue(! $action->allowed($row))
    @php
        $classes = 'inline-flex size-9 items-center justify-center rounded-md md:size-8 '.($action->isDanger()
            ? 'text-danger-600 hover:bg-danger-50 dark:hover:bg-danger-950'
            : 'text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-gray-100');
        $label = $action->getLabel();
        $nameJs = Js::from($action->name);
        $idJs = Js::from($id);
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
