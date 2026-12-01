@php $value = $column->display($row); @endphp
@switch($column->getType())
    @case('badge')
        <span class="inline-flex flex-wrap gap-1">
            @foreach ($value as $item)<x-dk::badge :variant="$column->badgeVariant($item)">{{ $item }}</x-dk::badge>@endforeach
        </span>
        @break
    @case('boolean')
        @if ($value)
            <x-dk::icon name="circle-check" class="inline size-5 text-success-600" /><span class="sr-only">{{ __('dk::ui.yes') }}</span>
        @else
            <x-dk::icon name="circle-x" class="inline size-5 text-gray-300 dark:text-gray-600" /><span class="sr-only">{{ __('dk::ui.no') }}</span>
        @endif
        @break
    @case('html')
        {{ $value }}
        @break
    @default
        @if ($value === null || $value === '')
            <span class="text-gray-400">—</span>
        @else
            {{ $value }}
        @endif
@endswitch
