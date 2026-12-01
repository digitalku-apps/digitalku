@props(['title' => null, 'steps' => [], 'current' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \Digitalku\Core\UI\Direction::for() }}" class="h-full">
<head>
    <x-dk::partials.head :title="$title" />
</head>
<body class="flex min-h-full flex-col font-sans">
    <main class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 px-4 py-10 md:flex-row">
        @if ($steps)
            <ol class="flex shrink-0 gap-2 overflow-x-auto md:w-56 md:flex-col">
                @foreach ($steps as $key => $label)
                    <li @class(['flex items-center gap-2 rounded-md px-3 py-2 text-sm whitespace-nowrap',
                        'bg-primary-50 font-medium text-primary-700 dark:bg-primary-950 dark:text-primary-300' => $key === $current,
                        'text-gray-500' => $key !== $current])>
                        <span class="inline-flex size-6 items-center justify-center rounded-full border text-xs">{{ $loop->iteration }}</span>
                        {{ $label }}
                    </li>
                @endforeach
            </ol>
        @endif
        <div class="dk-card min-w-0 flex-1 p-6 sm:p-8">
            @if ($title)<h1 class="mb-6 text-xl font-semibold">{{ $title }}</h1>@endif
            {{ $slot }}
        </div>
    </main>
    <footer class="flex justify-center px-4 py-6"><x-dk::credit /></footer>
    <x-dk::partials.confirm-host />
    <x-dk::partials.toast-host />
    @livewireScripts
</body>
</html>
