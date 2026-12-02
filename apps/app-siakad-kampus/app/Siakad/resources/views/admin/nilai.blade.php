<x-dk::layouts.admin :title="__('siakad::siakad.nilai.title').' — '.$kelas->label()" :description="$kelas->semester?->name().' · '.$kelas->prodi?->label()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, __('siakad::siakad.nilai.title') => $back, $kelas->label() => null]">
    <livewire:siakad-nilai-kelas :kelas-id="$kelas->id" />
</x-dk::layouts.admin>
