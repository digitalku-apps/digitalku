@php $t = fn (string $key, array $r = []) => __('dk::auth.profile.'.$key, $r); @endphp
<x-dk::layouts.admin :title="$t('security')" :description="$t('security_intro')"
                     :breadcrumbs="[__('dk::ui.profile') => null, $t('security') => null]">
    <div class="mx-auto max-w-3xl space-y-6">
        @if (session('status'))<x-dk::alert variant="success">{{ session('status') }}</x-dk::alert>@endif
        @error('two_factor')<x-dk::alert variant="danger">{{ $message }}</x-dk::alert>@enderror

        <x-dk::card :title="$t('password')" :description="$t('password_help')">
            <x-slot:actions>
                <x-dk::button variant="outline" size="sm" icon="key-round" @click="dk.drawer.open('change-password')">{{ $t('change_password') }}</x-dk::button>
            </x-slot:actions>
            <p class="text-sm text-gray-500">{{ $user->username }}</p>
        </x-dk::card>

        <x-dk::card :title="$t('two_factor')">
            <x-slot:actions>
                @if ($twoFactorEnabled)
                    <x-dk::badge variant="success" dot>{{ $t('two_factor_on') }}</x-dk::badge>
                @else
                    <x-dk::badge variant="warning" dot>{{ $t('two_factor_off') }}</x-dk::badge>
                @endif
            </x-slot:actions>
            @if ($twoFactorEnabled)
                <dl class="mb-4 grid gap-1 text-sm">
                    <div class="flex gap-2"><dt class="text-gray-500">{{ $t('method') }}:</dt><dd class="font-medium">{{ __('dk::auth.two_factor.method_'.$user->two_factor_method) }}</dd></div>
                    <div class="text-gray-500">{{ $t('recovery_left', ['count' => $recoveryLeft]) }}</div>
                </dl>
                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('dk.admin.profile.security.recovery-codes') }}" data-confirm="{{ $t('regenerate_confirm') }}">
                        @csrf
                        <x-dk::button type="submit" variant="outline" size="sm" icon="refresh-cw">{{ $t('regenerate_codes') }}</x-dk::button>
                    </form>
                    @if ($twoFactorRequired)
                        <x-dk::badge>{{ $t('required_by_role') }}</x-dk::badge>
                    @else
                        <form method="POST" action="{{ route('dk.admin.profile.security.two-factor.disable') }}" data-confirm="{{ $t('disable_confirm') }}" data-confirm-danger>
                            @csrf @method('DELETE')
                            <x-dk::button type="submit" variant="danger" size="sm" icon="shield-off">{{ $t('disable_two_factor') }}</x-dk::button>
                        </form>
                    @endif
                </div>
            @else
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.two_factor.setup_intro') }}</p>
                <x-dk::button :href="route('dk.2fa.setup')" size="sm" icon="shield-check">{{ __('dk::auth.two_factor.enable') }}</x-dk::button>
            @endif
        </x-dk::card>

        <x-dk::card :title="$databaseSessions ? $t('sessions') : $t('devices')" :description="$t('sessions_help')" :padding="false">
            <x-slot:actions>
                <form method="POST" action="{{ route('dk.admin.profile.security.sessions.destroy') }}" data-confirm="{{ $t('logout_others_confirm') }}" data-confirm-danger>
                    @csrf @method('DELETE')
                    <x-dk::button type="submit" variant="outline" size="sm" icon="log-out">{{ $t('logout_others') }}</x-dk::button>
                </form>
            </x-slot:actions>
            <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                @if ($databaseSessions)
                    @foreach ($sessions as $session)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-dk::icon :name="$session['agent']->mobile ? 'smartphone' : 'monitor'" class="size-5 text-gray-400" />
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-medium">{{ $session['agent']->label() }}</p>
                                <p class="text-gray-500"><span dir="ltr">{{ $session['ip'] }}</span> · {{ $t('last_active', ['time' => \Illuminate\Support\Carbon::createFromTimestamp($session['last_active'])->diffForHumans()]) }}</p>
                            </div>
                            @if ($session['current'])<x-dk::badge variant="success">{{ $t('this_device') }}</x-dk::badge>@endif
                        </li>
                    @endforeach
                @else
                    @foreach ($devices as $device)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-dk::icon :name="$device['agent']->mobile ? 'smartphone' : 'monitor'" class="size-5 text-gray-400" />
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-medium">{{ $device['agent']->label() }}</p>
                                <p class="text-gray-500"><span dir="ltr">{{ $device['ip'] }}</span> · {{ $t('last_active', ['time' => \Illuminate\Support\Carbon::parse($device['last_seen_at'])->diffForHumans()]) }}</p>
                            </div>
                        </li>
                    @endforeach
                @endif
            </ul>
        </x-dk::card>
    </div>

    <x-slot:drawers>
        <x-dk::drawer name="change-password" :title="$t('change_password')" :description="$t('password_help')" size="sm" :open="$errors->hasAny(['current_password', 'password'])">
            <form method="POST" action="{{ route('dk.admin.profile.security.password') }}" id="dk-change-password" class="space-y-4">
                @csrf @method('PUT')
                <x-dk::input name="current_password" type="password" :label="$t('current_password')" autocomplete="current-password" required />
                <x-dk::input name="password" type="password" :label="__('dk::auth.reset.new_password')" autocomplete="new-password" required />
                <x-dk::input name="password_confirmation" type="password" :label="__('dk::auth.reset.confirm_password')" autocomplete="new-password" required />
            </form>
            <x-slot:footer>
                <x-dk::button variant="ghost" @click="dk.drawer.close('change-password')">{{ $t('cancel') }}</x-dk::button>
                <x-dk::button type="submit" form="dk-change-password" @click="dirty = false">{{ $t('save') }}</x-dk::button>
            </x-slot:footer>
        </x-dk::drawer>
    </x-slot:drawers>
</x-dk::layouts.admin>
