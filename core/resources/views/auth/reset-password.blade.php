<x-dk::layouts.auth :title="__('dk::auth.reset.title')">
    <form method="POST" action="{{ route('dk.password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-dk::input name="username" :label="__('dk::auth.login.username')" :value="old('username', $username)" autocomplete="username" required />
        <x-dk::input name="password" type="password" :label="__('dk::auth.reset.new_password')" autocomplete="new-password" required autofocus />
        <x-dk::input name="password_confirmation" type="password" :label="__('dk::auth.reset.confirm_password')" autocomplete="new-password" required />
        <x-dk::button type="submit" class="w-full">{{ __('dk::auth.reset.submit') }}</x-dk::button>
    </form>
</x-dk::layouts.auth>
