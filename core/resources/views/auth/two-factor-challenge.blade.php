<x-dk::layouts.auth :title="__('dk::auth.two_factor.challenge_title')">
    @if (session('status'))<x-dk::alert variant="success" class="mb-4">{{ session('status') }}</x-dk::alert>@endif
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <form method="POST" action="{{ route('dk.2fa.challenge.store') }}" class="space-y-4">
            @csrf
            <div x-show="!recovery">
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                    {{ $method === 'email' ? __('dk::auth.two_factor.challenge_email') : __('dk::auth.two_factor.challenge_totp') }}
                </p>
                <x-dk::input name="code" :label="__('dk::auth.two_factor.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                             class="text-center font-mono text-lg tracking-[0.5em]" x-bind:disabled="recovery" autofocus />
            </div>
            <div x-show="recovery" x-cloak>
                <x-dk::input name="recovery_code" :label="__('dk::auth.two_factor.recovery_code')" autocomplete="off" class="font-mono" x-bind:disabled="!recovery" />
            </div>
            <x-dk::button type="submit" class="w-full">{{ __('dk::auth.two_factor.verify') }}</x-dk::button>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm">
            <button type="button" class="font-medium text-primary-600 hover:underline dark:text-primary-400" @click="recovery = !recovery">
                <span x-show="!recovery">{{ __('dk::auth.two_factor.use_recovery') }}</span>
                <span x-show="recovery" x-cloak>{{ __('dk::auth.two_factor.use_code') }}</span>
            </button>
            @if ($method === 'email')
                <form method="POST" action="{{ route('dk.2fa.challenge.resend') }}" x-data="{ wait: {{ (int) $resendIn }} }"
                      x-init="const t = setInterval(() => { wait > 0 ? wait-- : clearInterval(t) }, 1000)">
                    @csrf
                    <button type="submit" class="font-medium text-primary-600 hover:underline disabled:text-gray-400 disabled:no-underline dark:text-primary-400" x-bind:disabled="wait > 0">
                        {{ __('dk::auth.two_factor.resend') }}<span x-show="wait > 0" x-text="' (' + wait + ')'"></span>
                    </button>
                </form>
            @endif
        </div>
    </div>
    <p class="mt-6 text-center text-sm"><a href="{{ route('dk.login') }}" class="text-gray-500 hover:underline">{{ __('dk::auth.two_factor.back_to_login') }}</a></p>
</x-dk::layouts.auth>
