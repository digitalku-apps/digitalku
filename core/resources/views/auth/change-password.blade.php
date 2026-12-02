<x-dk::layouts.auth :title="__('dk::auth.change_password.title')">
    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.change_password.intro') }}</p>
    <form method="POST" action="{{ route('dk.password.change.store') }}" class="space-y-4">
        @csrf
        <x-dk::input name="current_password" type="password" :label="__('dk::auth.change_password.current')" autocomplete="current-password" required autofocus />
        <x-dk::input name="password" type="password" :label="__('dk::auth.reset.new_password')" autocomplete="new-password" required />
        <x-dk::input name="password_confirmation" type="password" :label="__('dk::auth.reset.confirm_password')" autocomplete="new-password" required />
        <x-dk::button type="submit" class="w-full">{{ __('dk::auth.change_password.submit') }}</x-dk::button>
    </form>
    <form method="POST" action="{{ route('dk.logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-500 hover:underline">{{ __('dk::auth.change_password.logout') }}</button>
    </form>
</x-dk::layouts.auth>
