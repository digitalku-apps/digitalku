<x-dk::layouts.admin :title="__('siakad::siakad.presensi.title').' — '.$kelas->label()" :description="$kelas->semester?->name().' · '.$kelas->prodi?->label()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, __('siakad::siakad.presensi.title') => $back, $kelas->label() => null]">
    <livewire:siakad-presensi-kelas :kelas-id="$kelas->id" />
</x-dk::layouts.admin>
