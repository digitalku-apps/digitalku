@php $t = fn (string $k, array $r = []) => __('siakad::siakad.krs.'.$k, $r); @endphp
<x-dk::layouts.admin :title="$t('mine')" :description="$semester ? $semester->name() : null"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, $t('mine') => null]">
    @if ($krs)
        <livewire:siakad-krs-editor :krs-id="$krs->id" />
    @else
        <x-dk::empty-state icon="clipboard-x" :title="$t('unavailable')" :description="$reason" />
    @endif
</x-dk::layouts.admin>
