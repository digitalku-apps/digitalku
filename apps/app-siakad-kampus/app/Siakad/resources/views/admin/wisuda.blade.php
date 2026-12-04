{{-- $page = saya (student) | peserta (participants) | periode (periods) --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.wisuda.'.$k, $r); @endphp
<x-dk::layouts.admin :title="$t($page.'_title')" :description="$t($page.'_description')"
                     :breadcrumbs="match ($page) {
                         'saya' => [__('siakad::siakad.menu.group_saya') => null, $t('saya_title') => null],
                         'periode' => [__('siakad::siakad.menu.group') => null, __('siakad::siakad.menu.master') => null, $t('periode_title') => null],
                         default => [__('siakad::siakad.menu.group') => null, $t('peserta_title') => null],
                     }">
    @if ($page === 'saya')
        @livewire('siakad-wisuda-saya')
    @elseif ($page === 'periode')
        @can('siakad.wisuda.create')
            <x-slot:actions><x-dk::button icon="plus" @click="dk.drawer.open('siakad-wisuda-periode-form')">{{ $t('periode_create') }}</x-dk::button></x-slot:actions>
        @endcan
        <div data-help="{{ $t('help.periods') }}">@livewire('siakad-wisuda-periode-table')</div>
        <x-slot:drawers>
            @canany(['siakad.wisuda.create', 'siakad.wisuda.update'])
                @livewire('siakad-wisuda-periode-form')
            @endcanany
        </x-slot:drawers>
    @else
        <x-slot:actions>
            @php $periodes = \App\Siakad\Wisuda\Models\Periode::options(); @endphp
            @if ($periodes !== [])
                <x-dk::dropdown width="w-80" data-help="{{ $t('help.print') }}">
                    <x-slot:trigger><x-dk::button variant="outline" icon="printer">{{ $t('print') }}</x-dk::button></x-slot:trigger>
                    @foreach ($periodes as $id => $nama)
                        <x-dk::dropdown.item icon="printer" :href="route('dk.siakad.admin.wisuda.cetak', $id)" target="_blank">{{ $t('print_title') }} · {{ $nama }}</x-dk::dropdown.item>
                        <x-dk::dropdown.item icon="file-badge" :href="route('dk.siakad.admin.wisuda.ijazah.periode', $id)" target="_blank" data-siakad-ijazah-periode>{{ $t('print_ijazah_all') }} · {{ $nama }}</x-dk::dropdown.item>
                    @endforeach
                </x-dk::dropdown>
            @endif
            <x-dk::button variant="outline" icon="calendar-range" :href="route('dk.siakad.admin.wisuda.periode')">{{ $t('periode_title') }}</x-dk::button>
            @can('siakad.wisuda.update')
                <x-dk::button icon="stamp" @click="dk.drawer.open('siakad-wisuda-yudisium')" data-siakad-yudisium data-help="{{ $t('help.yudisium') }}">{{ $t('yudisium') }}</x-dk::button>
            @endcan
        </x-slot:actions>
        <div data-help="{{ $t('help.participants') }}">@livewire('siakad-wisuda-peserta-table')</div>
        <x-slot:drawers>
            @can('siakad.wisuda.update')
                @livewire('siakad-wisuda-keputusan')
                @livewire('siakad-wisuda-yudisium')
                @livewire('siakad-wisuda-ijazah')
            @endcan
        </x-slot:drawers>
    @endif
</x-dk::layouts.admin>
