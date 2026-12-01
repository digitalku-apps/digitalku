@props(['lines' => 3])
<div {{ $attributes->class('animate-pulse space-y-3') }} aria-busy="true" aria-label="{{ __('dk::ui.loading') }}">
    @for ($i = 0; $i < $lines; $i++)
        <div class="h-3 rounded bg-gray-200 dark:bg-gray-800" style="width: {{ $i === $lines - 1 ? 60 : 100 }}%"></div>
    @endfor
</div>
