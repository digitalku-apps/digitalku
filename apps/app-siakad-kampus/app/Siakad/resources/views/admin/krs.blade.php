@php $t = fn (string $k, array $r = []) => __('siakad::siakad.krs.'.$k, $r); $m = $krs->mahasiswa; @endphp
<x-dk::layouts.admin :title="$t('title').' — '.$m?->nama" :description="$m?->nim.' · '.$m?->prodi?->label().' · '.$krs->semester?->name()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, $t('title') => $back, $m?->nim => null]">
    <livewire:siakad-krs-editor :krs-id="$krs->id" />
</x-dk::layouts.admin>
