<x-dk::card>
    <div class="flex items-center gap-4">
        <x-dk::avatar :name="auth()->user()?->name ?? ''" size="lg" />
        <div class="min-w-0">
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ __('dk::ui.dashboard_welcome') }}{{ auth()->user()?->name ? ', '.auth()->user()->name : '' }}</p>
            <p class="text-sm text-gray-500">{{ setting('general.identity.name') }} · {{ now()->translatedFormat('l, j F Y') }}</p>
        </div>
    </div>
</x-dk::card>
