<x-dk::layouts.admin :title="__('dk::ui.profile')" :breadcrumbs="[__('dk::ui.profile') => null]">
    <div class="mx-auto max-w-3xl space-y-6" x-data @dk-profile-saved.window="setTimeout(() => window.location.reload(), 600)">
        <livewire:dk-profile-form />

        <livewire:dk-notification-preferences />

        <x-dk::card :title="__('dk::auth.profile.security')" :description="__('dk::auth.profile.security_intro')">
            <x-slot:actions>
                <x-dk::button variant="outline" size="sm" icon="shield-check" :href="route('dk.admin.profile.security')">{{ __('dk::users.profile.manage_security') }}</x-dk::button>
            </x-slot:actions>
            @php $twoFactor = auth()->user()?->two_factor_confirmed_at !== null; @endphp
            <p class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                {{ __('dk::auth.profile.two_factor') }}:
                <x-dk::badge :variant="$twoFactor ? 'success' : 'warning'" dot>{{ __($twoFactor ? 'dk::auth.profile.two_factor_on' : 'dk::auth.profile.two_factor_off') }}</x-dk::badge>
            </p>
        </x-dk::card>

        @foreach (app(\Digitalku\Core\Users\Profile\ProfileRegistry::class)->for(auth()->user()) as $key => $view)
            <div data-profile-section="{{ $key }}">@include($view, ['user' => auth()->user()])</div>
        @endforeach
    </div>
</x-dk::layouts.admin>
