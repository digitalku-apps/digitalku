@props(['name' => null, 'label' => null, 'description' => null, 'id' => null])
@php $id ??= $name ? 'dk-'.str_replace(['.', '[', ']'], '-', $name) : 'dk-cb-'.uniqid(); @endphp
<label for="{{ $id }}" class="flex cursor-pointer items-start gap-2.5">
    <input type="checkbox" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif
           {{ $attributes->class('mt-0.5 size-4 rounded border-gray-300 text-primary-600 accent-primary-600 focus:ring-primary-500 dark:border-gray-600') }}>
    <span class="text-sm">
        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $label ?? $slot }}</span>
        @if ($description)<span class="block text-gray-500 dark:text-gray-400">{{ $description }}</span>@endif
    </span>
</label>
