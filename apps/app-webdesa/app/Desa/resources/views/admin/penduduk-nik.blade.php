<div class="flex flex-wrap items-center gap-x-6 gap-y-2" data-penduduk-nik>
    <div><div class="text-xs text-gray-500">{{ __('desa::desa.penduduk.nik') }}</div><div class="font-mono">{{ $nik }}</div></div>
    @if ($kk !== null)<div><div class="text-xs text-gray-500">{{ __('desa::desa.penduduk.no_kk') }}</div><div class="font-mono">{{ $kk }}</div></div>@endif
    @unless ($terbuka)
        <x-dk::button variant="outline" size="sm" icon="eye" wire:click="tampilkan" data-help="{{ __('desa::desa.penduduk.help.tampilkan') }}" data-penduduk-tampilkan>{{ __('desa::desa.penduduk.tampilkan_nik') }}</x-dk::button>
    @endunless
</div>
