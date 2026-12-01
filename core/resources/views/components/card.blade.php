@props(['title' => null, 'description' => null, 'padding' => true])
<section {{ $attributes->class('dk-card') }}>
    @if ($title || isset($actions))
        <header class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4 dark:border-gray-800">
            <div class="min-w-0">
                @if ($title)<h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h2>@endif
                @if ($description)<p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>@endif
            </div>
            @isset($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div @class(['p-5' => $padding])>{{ $slot }}</div>
    @isset($footer)
        <footer class="flex items-center justify-end gap-2 border-t border-gray-200 px-5 py-3 dark:border-gray-800">{{ $footer }}</footer>
    @endisset
</section>
