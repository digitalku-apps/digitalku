<x-dk::layouts.auth :title="__('dk::auth.two_factor.recovery_title')">
    @if (session('status'))<x-dk::alert variant="success" class="mb-4">{{ session('status') }}</x-dk::alert>@endif
    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dk::auth.two_factor.recovery_intro') }}</p>
    @php $text = implode("\n", $codes); @endphp
    <div x-data="{ text: @js($text), copied: @js(__('dk::ui.copied')) }">
        <ul class="mb-4 grid grid-cols-2 gap-2 rounded-lg bg-gray-100 p-4 font-mono text-sm dark:bg-gray-800" dir="ltr">
            @foreach ($codes as $code)<li class="select-all">{{ $code }}</li>@endforeach
        </ul>
        <div class="mb-6 flex gap-2">
            <x-dk::button variant="outline" size="sm" icon="copy" @click="navigator.clipboard.writeText(text); dk.toast(copied, 'success')">{{ __('dk::auth.two_factor.copy') }}</x-dk::button>
            <x-dk::button variant="outline" size="sm" icon="download"
                          @click="const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([text], { type: 'text/plain' })); a.download = 'recovery-codes.txt'; a.click()">{{ __('dk::auth.two_factor.download') }}</x-dk::button>
        </div>
    </div>
    <x-dk::button :href="route('dk.admin.dashboard')" class="w-full">{{ __('dk::auth.two_factor.saved') }}</x-dk::button>
</x-dk::layouts.auth>
