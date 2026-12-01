{{--
    License summary with an "I understand and agree" checkbox (installer step 1, spec 10 §5).
    <x-dk::license-notice name="accept_license" wire:model="acceptLicense" />
--}}
@props(['name' => 'accept_license', 'error' => null])
<div class="space-y-3 rounded-lg border border-gray-200 p-4 text-sm dark:border-gray-800" data-dk-license-notice>
    <p class="font-semibold text-gray-900 dark:text-gray-100">{{ __('dk::attribution.notice.title') }}</p>
    <p class="text-gray-600 dark:text-gray-400">{{ __('dk::attribution.notice.license') }}</p>
    <p class="text-gray-600 dark:text-gray-400">{{ __('dk::attribution.notice.credit') }}</p>
    <p class="font-medium text-gray-800 dark:text-gray-200">{{ __('dk::attribution.notice.consequence', ['days' => \Digitalku\Core\Attribution\Attribution::GRACE_DAYS]) }}</p>
    <x-dk::checkbox :id="'license-'.$name" :name="$name" value="1" :label="__('dk::attribution.notice.accept')" {{ $attributes }} required />
    @if ($error)<p class="text-xs text-danger-600">{{ $error }}</p>@endif
</div>
