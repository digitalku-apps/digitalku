@php $t = fn (string $k, array $r = []) => __('siakad::siakad.akun.'.$k, $r); @endphp
<div>
    <x-dk::drawer name="siakad-credentials" :title="$t('title')" size="sm" :confirm-dirty="false">
        @if ($password)
            <div class="space-y-4" x-data="{ text: @js(__('siakad::siakad.akun.copy_text', ['url' => route('dk.login'), 'username' => $username, 'password' => $password])), copied: @js(__('dk::ui.copied')) }" data-siakad-credentials>
                <x-dk::alert variant="warning">{{ $t('once', ['name' => $name]) }}</x-dk::alert>
                <dl class="space-y-3 text-sm">
                    <div><dt class="dk-label">{{ __('dk::auth.login.username') }}</dt><dd class="font-mono text-base" dir="ltr">{{ $username }}</dd></div>
                    <div><dt class="dk-label">{{ $t('password') }}</dt><dd class="font-mono text-base" dir="ltr" data-siakad-password>{{ $password }}</dd></div>
                </dl>
                <p class="text-xs text-gray-500">{{ $t('must_change') }}</p>
                <x-dk::button variant="outline" icon="copy" @click="navigator.clipboard.writeText(text); dk.toast(copied, 'success')">{{ $t('copy') }}</x-dk::button>
            </div>
        @endif
        <x-slot:footer>
            <x-dk::button variant="ghost" wire:click="clear" @click="dk.drawer.close('siakad-credentials')">{{ __('siakad::siakad.akun.done') }}</x-dk::button>
        </x-slot:footer>
    </x-dk::drawer>
</div>
