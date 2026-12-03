@php
    $d = app(\App\Siakad\Support\Dasbor::class)->mahasiswa(auth()->user());
    $t = fn (string $k, array $r = []) => __('siakad::siakad.dasbor.'.$k, $r);
    $rp = fn ($n) => \App\Siakad\Keuangan\Kasir::rupiah($n);
    $hover = 'block rounded-xl transition hover:ring-2 hover:ring-primary-200 dark:hover:ring-primary-900';
@endphp
@if ($d)
    <div class="space-y-4" data-siakad-widget="mahasiswa">
        <p class="text-sm text-gray-500">{{ $d['mahasiswa']->nim }} · {{ $d['mahasiswa']->prodi?->label() }}{{ $d['semester'] ? ' · '.$d['semester']->name() : '' }}</p>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('dk.siakad.admin.krs.saya') }}" wire:navigate class="{{ $hover }}">
                <x-dk::stat-card variant="primary" :label="$t('krs_status')" :value="__('siakad::siakad.krs.status_list.'.($d['krs']?->status ?? 'belum'))" icon="clipboard-list"
                                 :variant="match ($d['krs']?->status) { 'disetujui' => 'success', 'dikembalikan' => 'danger', 'diajukan' => 'warning', default => 'primary' }" />
            </a>
            <a href="{{ route('dk.siakad.admin.transkrip') }}" wire:navigate class="{{ $hover }}">
                <x-dk::stat-card variant="accent" :label="$t('ipk')" :value="$d['ipk'] === null ? '—' : number_format($d['ipk'], 2)" icon="award" />
            </a>
            <a href="{{ route('dk.siakad.admin.khs') }}" wire:navigate class="{{ $hover }}">
                <x-dk::stat-card variant="info" :label="__('siakad::siakad.nilai.sks_lulus')" :value="$d['sks']" icon="sigma" />
            </a>
            <a href="{{ route('dk.siakad.admin.tagihan.saya') }}" wire:navigate class="{{ $hover }}">
                <x-dk::stat-card variant="success" :label="$t('remaining')" :value="$d['sisa'] > 0 ? $rp($d['sisa']) : $t('paid_off')" icon="wallet" :variant="$d['sisa'] > 0 ? 'danger' : 'primary'" />
            </a>
        </div>
        @include('siakad::widgets.partials.hari-ini', ['jadwal' => $d['hari_ini']])
    </div>
@endif
