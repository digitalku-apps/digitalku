{{-- $page = pendaftar (applicants) | gelombang (waves) | detail (one applicant, $pendaftar) --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.pmb.'.$k, $r); @endphp
@if ($page === 'detail')
    <x-dk::layouts.admin :title="$pendaftar->nomor.' · '.$pendaftar->nama" :description="$pendaftar->gelombang?->nama"
                         :breadcrumbs="[__('siakad::siakad.menu.group') => null, $t('title') => route('dk.siakad.admin.pmb'), $pendaftar->nomor => null]">
        @livewire('siakad-pmb-detail', ['pendaftarId' => $pendaftar->id])
        <x-slot:drawers>@livewire('siakad-credentials')</x-slot:drawers>
    </x-dk::layouts.admin>
@else
    <x-dk::layouts.admin :title="$t($page === 'gelombang' ? 'gelombang_title' : 'title')" :description="$t($page === 'gelombang' ? 'gelombang_description' : 'description')"
                         :breadcrumbs="$page === 'gelombang' ? [__('siakad::siakad.menu.group') => null, __('siakad::siakad.menu.master') => null, $t('gelombang_title') => null]
                                                             : [__('siakad::siakad.menu.group') => null, $t('title') => null]">
        <x-slot:actions>
            @if ($page === 'gelombang')
                @can('siakad.pmb.create')
                    <x-dk::button icon="plus" @click="dk.drawer.open('siakad-pmb-gelombang-form')">{{ $t('gelombang_create') }}</x-dk::button>
                @endcan
            @else
                <x-dk::button variant="outline" icon="calendar-plus" :href="route('dk.siakad.admin.pmb.gelombang')" data-help="{{ $t('help.waves') }}">{{ $t('gelombang_title') }}</x-dk::button>
                <x-dk::button variant="outline" icon="external-link" :href="\App\Siakad\Situs\Publik::url('situs.pmb')" target="_blank" data-help="{{ $t('help.public') }}">{{ $t('view_form') }}</x-dk::button>
            @endif
        </x-slot:actions>
        @if ($page === 'gelombang')
            <div data-help="{{ $t('help.waves_table') }}">@livewire('siakad-pmb-gelombang-table')</div>
            <x-slot:drawers>
                @canany(['siakad.pmb.create', 'siakad.pmb.update'])
                    @livewire('siakad-pmb-gelombang-form')
                @endcanany
            </x-slot:drawers>
        @else
            @if (\App\Siakad\Pmb\Models\Gelombang::terbuka() === null)
                <x-dk::alert variant="warning" class="mb-4" data-siakad-pmb-closed>{{ $t('no_open_wave') }}</x-dk::alert>
            @endif
            <div data-help="{{ $t('help.applicants') }}">@livewire('siakad-pmb-pendaftar-table')</div>
        @endif
    </x-dk::layouts.admin>
@endif
