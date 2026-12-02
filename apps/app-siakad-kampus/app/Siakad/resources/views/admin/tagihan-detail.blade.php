<x-dk::layouts.admin :title="__('siakad::siakad.keuangan.bill').' '.$tagihan->nomor" :description="$tagihan->mahasiswa?->nim.' · '.$tagihan->mahasiswa?->nama"
                     :breadcrumbs="$staff ? [__('siakad::siakad.menu.keuangan') => null, __('siakad::siakad.keuangan.bills') => route('dk.siakad.admin.keuangan.tagihan'), $tagihan->nomor => null]
                                          : [__('siakad::siakad.menu.keuangan') => null, __('siakad::siakad.menu.tagihan_saya') => route('dk.siakad.admin.tagihan.saya'), $tagihan->nomor => null]">
    @livewire('siakad-tagihan-detail', ['tagihanId' => $tagihan->id])
</x-dk::layouts.admin>
