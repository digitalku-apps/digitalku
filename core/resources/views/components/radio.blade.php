@props(['name', 'value', 'label' => null, 'description' => null, 'id' => null])
@php $id ??= 'dk-'.str_replace(['.', '[', ']'], '-', $name).'-'.$value; @endphp
<label for="{{ $id }}" class="flex cursor-pointer items-start gap-2.5">
    <input type="radio" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}"
           {{ $attributes->class('mt-0.5 size-4 border-gray-300 accent-primary-600 dark:border-gray-600') }}>
    <span class="text-sm">
        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $label ?? $slot }}</span>
        @if ($description)<span class="block text-gray-500 dark:text-gray-400">{{ $description }}</span>@endif
    </span>
</label>
