@php $email = auth()->user()?->email; @endphp
<x-dk::layouts.auth :title="__('dk::auth.two_factor.setup_title')">
    @if ($required)
        <x-dk::alert variant="warning" class="mb-4">{{ __('dk::auth.two_factor.required') }}</x-dk::alert>
    @else
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.two_factor.setup_intro') }}</p>
    @endif
    @if (session('status'))<x-dk::alert variant="success" class="mb-4">{{ session('status') }}</x-dk::alert>@endif

    @if ($method === null)
        <p class="dk-label">{{ __('dk::auth.two_factor.choose_method') }}</p>
        <div class="space-y-3">
            @foreach ($methods as $option)
                <a href="{{ route('dk.2fa.setup', ['method' => $option]) }}"
                   class="flex items-start gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-primary-400 hover:bg-primary-50 dark:border-gray-700 dark:hover:bg-primary-950">
                    <x-dk::icon :name="$option === 'totp' ? 'smartphone' : 'mail'" class="mt-0.5 size-5 text-primary-600" />
                    <span class="min-w-0 flex-1 text-sm">
                        <span class="flex items-center gap-2 font-medium text-gray-900 dark:text-gray-100">
                            {{ __('dk::auth.two_factor.method_'.$option) }}
                            @if ($option === 'totp')<x-dk::badge variant="success">{{ __('dk::auth.two_factor.recommended') }}</x-dk::badge>@endif
                        </span>
                        <span class="text-gray-500 dark:text-gray-400">{{ __('dk::auth.two_factor.method_'.$option.'_help', ['email' => $email]) }}</span>
                    </span>
                    <x-dk::icon name="chevron-right" class="size-4 text-gray-400 rtl:rotate-180" />
                </a>
            @endforeach
        </div>
        @unless (in_array('email', $methods, true))
            <p class="mt-3 text-xs text-gray-500">{{ __('dk::auth.two_factor.email_unavailable') }}</p>
        @endunless
    @elseif ($method === 'totp')
        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.two_factor.scan') }}</p>
        <div class="mx-auto mb-4 w-fit rounded-lg bg-white p-3 [&_svg]:size-48">{!! $qr !!}</div>
        <p class="text-xs text-gray-500">{{ __('dk::auth.two_factor.manual') }}</p>
        <p class="mb-4 select-all break-all rounded-md bg-gray-100 px-3 py-2 font-mono text-sm dark:bg-gray-800" dir="ltr">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
        <form method="POST" action="{{ route('dk.2fa.setup.totp') }}" class="space-y-4">
            @csrf
            <x-dk::input name="code" :label="__('dk::auth.two_factor.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                         class="text-center font-mono text-lg tracking-[0.5em]" required autofocus />
            <x-dk::button type="submit" class="w-full">{{ __('dk::auth.two_factor.confirm') }}</x-dk::button>
        </form>
    @else
        @if ($pendingEmail)
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.two_factor.enter_email_code', ['email' => $pendingEmail]) }}</p>
            <form method="POST" action="{{ route('dk.2fa.setup.email.confirm') }}" class="space-y-4">
                @csrf
                <x-dk::input name="code" :label="__('dk::auth.two_factor.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                             class="text-center font-mono text-lg tracking-[0.5em]" required autofocus />
                <x-dk::button type="submit" class="w-full">{{ __('dk::auth.two_factor.confirm') }}</x-dk::button>
            </form>
            <form method="POST" action="{{ route('dk.2fa.setup.email') }}" class="mt-3 text-center">
                @csrf
                <button type="submit" class="text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">{{ __('dk::auth.two_factor.resend') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('dk.2fa.setup.email') }}">
                @csrf
                @error('code')<x-dk::alert variant="danger" class="mb-4">{{ $message }}</x-dk::alert>@enderror
                <x-dk::button type="submit" icon="send" class="w-full">{{ __('dk::auth.two_factor.send_code', ['email' => $email]) }}</x-dk::button>
            </form>
        @endif
    @endif

    <div class="mt-6 flex items-center justify-between text-sm">
        @if ($method !== null && count($methods) > 1)
            <a href="{{ route('dk.2fa.setup') }}" class="text-gray-500 hover:underline">{{ __('dk::auth.two_factor.change_method') }}</a>
        @else
            <span></span>
        @endif
        <form method="POST" action="{{ route('dk.logout') }}">
            @csrf
            <button type="submit" class="text-gray-500 hover:underline">{{ __('dk::auth.logout') }}</button>
        </form>
    </div>
</x-dk::layouts.auth>
