{{-- Placeholder sampai theme engine (Fase 1) tersedia. --}}
<x-dk::layouts.blank :title="config('app.name')">
    <main class="flex min-h-[70vh] flex-col items-center justify-center gap-4 p-6 text-center">
        <h1 class="font-heading text-3xl font-semibold">{{ config('app.name') }}</h1>
        <p class="text-gray-500">Siakad Kampus</p>
        <x-dk::button :href="route('dk.admin.dashboard')" icon="layout-dashboard">Admin</x-dk::button>
    </main>
</x-dk::layouts.blank>
