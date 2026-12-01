<x-dk::layouts.auth :title="__('dk::auth.confirm.title')">
    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.confirm.intro') }}</p>
    <form method="POST" action="{{ route('dk.password.confirm.store') }}" class="space-y-4">
        @csrf
        <x-dk::input name="password" type="password" :label="__('dk::auth.login.password')" autocomplete="current-password" required autofocus />
        <x-dk::button type="submit" class="w-full">{{ __('dk::auth.confirm.submit') }}</x-dk::button>
    </form>
</x-dk::layouts.auth>
