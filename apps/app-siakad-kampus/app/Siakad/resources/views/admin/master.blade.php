{{-- Generic master page: table + create/edit drawer. $master = fakultas | prodi | semester | ruang --}}
@php
    $t = fn (string $k) => __("siakad::siakad.{$master}.{$k}");
    $orang = in_array($master, ['dosen', 'mahasiswa'], true);
    $keuangan = in_array($master, ['tarif', 'dispensasi'], true);
    $crumbs = $keuangan ? [__('siakad::siakad.menu.keuangan') => null, $t('title') => null] : ($orang || $master === 'kelas' ? [__('siakad::siakad.menu.group') => null, $t('title') => null]
        : [__('siakad::siakad.menu.group') => null, __('siakad::siakad.menu.master') => null, $t('title') => null]);
@endphp
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="$crumbs">
    @can("siakad.{$master}.create")
        <x-slot:actions>
            @if ($master === 'kelas')
                <x-dk::button variant="outline" icon="copy" data-help="{{ __('siakad::siakad.kelas.help.copy') }}"
                              @click="dk.confirm({ message: {{ Js::from(__('siakad::siakad.kelas.copy_confirm')) }} }).then(ok => ok && Livewire.dispatch('siakad-kelas-copy'))">{{ __('siakad::siakad.kelas.copy') }}</x-dk::button>
            @endif
            @if ($orang && Route::has('dk.import-export.admin.import') && auth()->user()?->can('import-export.imports.create'))
                <x-dk::button variant="outline" icon="upload" :href="route('dk.import-export.admin.import', 'siakad.'.$master)" data-siakad-import
                              data-help="{{ __('siakad::siakad.import.help') }}">{{ __('siakad::siakad.import.button') }}</x-dk::button>
            @endif
            <x-dk::button icon="plus" @click="dk.drawer.open('siakad-{{ $master }}-form')">{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    @livewire("siakad-{$master}-table")

    <x-slot:drawers>
        @canany(["siakad.{$master}.create", "siakad.{$master}.update"])
            @livewire("siakad-{$master}-form")
        @endcanany
        @if ($orang)
            @can("siakad.{$master}.update")
                @if ($master === 'mahasiswa')
                    @livewire('siakad-mahasiswa-status')
                @endif
            @endcan
            @if ($master === 'mahasiswa')
                @can('siakad.tagihan.update')
                    @livewire('siakad-mahasiswa-keuangan')
                @endcan
            @endif
            @livewire('siakad-credentials')
        @endif
    </x-slot:drawers>
</x-dk::layouts.admin>
