@props(['name' => null, 'label' => null, 'description' => null, 'id' => null])
@php $id ??= $name ? 'dk-'.str_replace(['.', '[', ']'], '-', $name) : 'dk-tg-'.uniqid(); @endphp
<label for="{{ $id }}" class="flex cursor-pointer items-start justify-between gap-4">
    <span class="text-sm">
        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $label ?? $slot }}</span>
        @if ($description)<span class="block text-gray-500 dark:text-gray-400">{{ $description }}</span>@endif
    </span>
    <span class="relative inline-flex shrink-0">
        <input type="checkbox" role="switch" id="{{ $id }}" @if ($name) name="{{ $name }}" @endif {{ $attributes->class('peer sr-only') }}>
        <span class="h-6 w-11 rounded-full bg-gray-300 transition peer-checked:bg-primary-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary-500 peer-disabled:opacity-50 dark:bg-gray-700"></span>
        <span class="absolute start-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
    </span>
</label>
