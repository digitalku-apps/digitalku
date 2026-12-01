<x-dk::layouts.auth :title="__('dk::auth.login.title')">
    @if (session('status'))<x-dk::alert variant="success" class="mb-4">{{ session('status') }}</x-dk::alert>@endif
    <form method="POST" action="{{ route('dk.login.store') }}" class="space-y-4">
        @csrf
        <x-dk::input name="username" :label="__('dk::auth.login.username')" :value="old('username')" autocomplete="username" autocapitalize="none" required autofocus />
        <x-dk::input name="password" type="password" :label="__('dk::auth.login.password')" autocomplete="current-password" required />
        <div class="flex items-center justify-between gap-4">
            <x-dk::checkbox name="remember" value="1" :label="__('dk::auth.login.remember')" />
            @if (Route::has('dk.password.request'))
                <a href="{{ route('dk.password.request') }}" class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">{{ __('dk::auth.login.forgot') }}</a>
            @endif
        </div>
        <x-dk::button type="submit" class="w-full">{{ __('dk::auth.login.submit') }}</x-dk::button>
    </form>
</x-dk::layouts.auth>
