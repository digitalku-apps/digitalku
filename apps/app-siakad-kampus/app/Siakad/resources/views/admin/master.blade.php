{{-- Generic master page: table + create/edit drawer. $master = fakultas | prodi | semester | ruang --}}
@php
    $t = fn (string $k) => __("siakad::siakad.{$master}.{$k}");
    $orang = in_array($master, ['dosen', 'mahasiswa'], true);
    $keuangan = in_array($master, ['tarif', 'dispensasi'], true);
    $crumbs = $master === 'halaman' ? [__('siakad::siakad.menu.situs') => null, $t('title') => null] : ($keuangan ? [__('siakad::siakad.menu.keuangan') => null, $t('title') => null] : ($orang || in_array($master, ['kelas', 'pengumuman'], true) ? [__('siakad::siakad.menu.group') => null, $t('title') => null]
        : [__('siakad::siakad.menu.group') => null, __('siakad::siakad.menu.master') => null, $t('title') => null]));
@endphp
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')"
                     :breadcrumbs="$crumbs">
    @can("siakad.{$master}.create")
        <x-slot:actions>
            @if ($master === 'kelas')
                <x-dk::button variant="outline" icon="copy" data-help="{{ __('siakad::siakad.kelas.help.copy') }}"
                              @click="dk.confirm({ message: {{ Js::from(__('siakad::siakad.kelas.copy_confirm')) }} }).then(ok => ok && Livewire.dispatch('siakad-kelas-copy'))">{{ __('siakad::siakad.kelas.copy') }}</x-dk::button>
            @endif
            @if (in_array($master, ['dosen', 'mahasiswa', 'matakuliah', 'kelas'], true) && Route::has('dk.import-export.admin.import') && auth()->user()?->can('import-export.imports.create'))
                <x-dk::dropdown width="w-56" data-help="{{ __('siakad::siakad.import.help') }}">
                    <x-slot:trigger><x-dk::button variant="outline" icon="upload" data-siakad-import-menu>{{ __('siakad::siakad.import.button') }}</x-dk::button></x-slot:trigger>
                    <x-dk::dropdown.item icon="upload" :href="route('dk.import-export.admin.import', 'siakad.'.$master)" data-siakad-import>{{ __('siakad::siakad.import.from_file') }}</x-dk::dropdown.item>
                    <x-dk::dropdown.item icon="file-spreadsheet" :href="route('dk.import-export.admin.template', ['siakad.'.$master, 'format' => 'xlsx'])" data-siakad-template>{{ __('siakad::siakad.import.template_xlsx') }}</x-dk::dropdown.item>
                    <x-dk::dropdown.item icon="file" :href="route('dk.import-export.admin.template', ['siakad.'.$master, 'format' => 'csv'])">{{ __('siakad::siakad.import.template_csv') }}</x-dk::dropdown.item>
                    @if ($master === 'kelas' && auth()->user()?->can('siakad.nilai.update'))
                        <x-dk::dropdown.item icon="graduation-cap" :href="route('dk.import-export.admin.import', 'siakad.nilai')" data-siakad-import-nilai>{{ __('siakad::siakad.import.nilai_menu') }}</x-dk::dropdown.item>
                        <x-dk::dropdown.item icon="file-spreadsheet" :href="route('dk.import-export.admin.template', ['siakad.nilai', 'format' => 'xlsx'])">{{ __('siakad::siakad.import.nilai_template') }}</x-dk::dropdown.item>
                    @endif
                </x-dk::dropdown>
            @endif
            @if ($master === 'halaman')
                <x-dk::button variant="outline" icon="external-link" :href="\App\Siakad\Situs\Publik::url('home')" target="_blank" data-help="{{ $t('help.view_site') }}">{{ $t('view_site') }}</x-dk::button>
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
