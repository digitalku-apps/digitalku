<x-dk::layouts.auth :title="__('dk::auth.reset.forgot_title')">
    @if (! $mailConfigured)
        <x-dk::alert variant="info">{{ __('dk::auth.reset.unavailable') }}</x-dk::alert>
    @else
        @if (session('status'))<x-dk::alert variant="success" class="mb-4">{{ session('status') }}</x-dk::alert>@endif
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.reset.forgot_intro') }}</p>
        <form method="POST" action="{{ route('dk.password.email') }}" class="space-y-4">
            @csrf
            <x-dk::input name="username" :label="__('dk::auth.login.username')" :value="old('username')" autocomplete="username" autocapitalize="none" required autofocus />
            <x-dk::button type="submit" class="w-full">{{ __('dk::auth.reset.send') }}</x-dk::button>
        </form>
    @endif
    <p class="mt-6 text-center text-sm"><a href="{{ route('dk.login') }}" class="text-gray-500 hover:underline">{{ __('dk::auth.reset.back') }}</a></p>
</x-dk::layouts.auth>
