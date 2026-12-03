@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.keuangan.'.$k, $r);
    $rp = fn ($n) => \App\Siakad\Keuangan\Kasir::rupiah($n);
    $badge = ['belum' => 'danger', 'sebagian' => 'warning', 'lunas' => 'success', 'batal' => 'gray'];
@endphp
<x-dk::layouts.admin :title="__('siakad::siakad.menu.tagihan_saya')" :description="$t('mine_description')"
                     :breadcrumbs="[__('siakad::siakad.menu.keuangan') => null, __('siakad::siakad.menu.tagihan_saya') => null]">
    @if ($tagihan->isEmpty())
        <x-dk::empty-state icon="receipt" :title="$t('mine_empty')" />
    @else
        @if ($sisa > 0)<x-dk::alert variant="warning" class="mb-4" data-siakad-outstanding data-help="{{ $t('help.outstanding') }}">{{ $t('mine_outstanding', ['sisa' => $rp($sisa)]) }}</x-dk::alert>@endif
        <div class="space-y-3" data-siakad-my-bills data-help="{{ $t('help.my_bills') }}">
            @foreach ($tagihan as $tg)
                <a href="{{ route('dk.siakad.admin.keuangan.tagihan.show', $tg->id) }}" wire:navigate data-siakad-my-bill="{{ $tg->nomor }}"
                   class="block rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-400 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $t('jenis_'.$tg->jenis) }}{{ $tg->semester ? ' · '.$tg->semester->name() : '' }}</p>
                            <p class="text-xs text-gray-500">{{ $tg->nomor }}@if ($tg->jatuh_tempo) · {{ $t('due') }} {{ $tg->jatuh_tempo->translatedFormat('j M Y') }}@endif</p>
                        </div>
                        <div class="text-end">
                            <p class="font-semibold tabular-nums">{{ $rp($tg->total) }}</p>
                            @if ($tg->terbuka())<p class="text-xs text-gray-500">{{ $t('remaining') }} {{ $rp($tg->sisa()) }}</p>@endif
                        </div>
                        <x-dk::badge :variant="$badge[$tg->status]">{{ $t('status_list.'.$tg->status) }}</x-dk::badge>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-dk::layouts.admin>
