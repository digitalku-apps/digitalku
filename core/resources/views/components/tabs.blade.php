@props(['tabs' => [], 'active' => null])
@php $active ??= array_key_first($tabs); @endphp
<div x-data="{ active: @js($active) }" {{ $attributes }}>
    <div class="flex gap-1 overflow-x-auto border-b border-gray-200 dark:border-gray-800" role="tablist">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" @click="active = @js($key)" :aria-selected="active === @js($key)"
                    class="-mb-px whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium transition"
                    :class="active === @js($key)
                        ? 'border-primary-600 text-primary-600 dark:text-primary-400'
                        : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'">
                {{ $label }}
            </button>
        @endforeach
    </div>
    <div class="pt-4">{{ $slot }}</div>
</div>
