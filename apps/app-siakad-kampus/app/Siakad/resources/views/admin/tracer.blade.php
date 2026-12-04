{{-- $page = isi (graduate) | alumni (staff) --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.tracer.'.$k, $r); @endphp
<x-dk::layouts.admin :title="$t($page.'_title')" :description="$t($page.'_description')"
                     :breadcrumbs="[__($page === 'isi' ? 'siakad::siakad.menu.group_saya' : 'siakad::siakad.menu.group') => null, $t($page.'_title') => null]">
    @if ($page === 'isi')
        @livewire('siakad-tracer-isi')
    @else
        @livewire('siakad-tracer-rekap')
        <div class="mt-6" data-help="{{ $t('help.alumni') }}">@livewire('siakad-tracer-alumni-table')</div>
    @endif
</x-dk::layouts.admin>
