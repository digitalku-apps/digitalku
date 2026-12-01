@props(['label' => null, 'for' => null, 'help' => null, 'error' => null, 'required' => false])
<div {{ $attributes->merge(['data-dk-field' => true]) }}>
    @if ($label)
        <label @if ($for) for="{{ $for }}" @endif class="dk-label">
            {{ $label }}@if ($required)<span class="text-danger-500"> *</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if ($error)
        <p class="mt-1.5 text-xs text-danger-600 dark:text-danger-400">{{ $error }}</p>
    @elseif ($help)
        <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">{{ $help }}</p>
    @endif
</div>
