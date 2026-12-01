@props(['icon' => 'inbox', 'title' => null, 'description' => null])
<div {{ $attributes->class('flex flex-col items-center justify-center px-6 py-12 text-center') }}>
    <span class="inline-flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800">
        <x-dk::icon :name="$icon" class="size-6" />
    </span>
    <p class="mt-4 font-medium text-gray-900 dark:text-gray-100">{{ $title ?? __('dk::ui.no_data') }}</p>
    @if ($description)<p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
