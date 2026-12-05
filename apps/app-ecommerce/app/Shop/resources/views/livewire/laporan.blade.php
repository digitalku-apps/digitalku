@php
    $t = fn (string $k, array $r = []) => __('shop::shop.laporan.'.$k, $r);
    $rp = fn ($n) => \App\Shop\Support\Rupiah::format((int) $n);
    $uang = ['produk' => [3], 'kategori' => [2], 'kupon' => [2, 3], 'shift' => [3, 5, 6, 7, 8], 'stok' => [3]][$tab] ?? [];
    $input = 'rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900';
@endphp
<div class="space-y-4" data-laporan="{{ $tab }}">
    <div class="flex flex-wrap items-end gap-3" data-help="{{ $t('help.filter') }}">
        @if ($tab !== 'stok')
            <label class="text-sm">{{ $t('dari') }}<br><input type="date" wire:model.live="dari" class="{{ $input }}"></label>
            <label class="text-sm">{{ $t('sampai') }}<br><input type="date" wire:model.live="sampai" class="{{ $input }}"></label>
            <div class="flex flex-wrap gap-1">
                @foreach (['hari', '7', '30', 'bulan', 'bulan_lalu'] as $p)
                    <button type="button" wire:click="periode('{{ $p }}')" class="rounded-lg border border-gray-300 px-2.5 py-2 text-xs hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">{{ $t('preset_'.$p) }}</button>
                @endforeach
            </div>
            @if (! in_array($tab, ['kupon', 'shift'], true))
                <label class="text-sm">{{ $t('kanal') }}<br>
                    <select wire:model.live="kanal" class="{{ $input }}"><option value="">{{ $t('semua_kanal') }}</option>@foreach (\App\Shop\Laporan\Laporan::KANAL as $k)<option value="{{ $k }}">{{ $t('kanal_'.$k) }}</option>@endforeach</select></label>
            @endif
        @endif
        @if ($bisaEkspor)
            <x-dk::button variant="outline" icon="download" wire:click="ekspor" class="ms-auto" data-laporan-ekspor>{{ $t('ekspor') }}</x-dk::button>
        @endif
    </div>

    <nav class="flex flex-wrap gap-1 border-b border-gray-200 dark:border-gray-800">
        @foreach (\App\Shop\Laporan\Livewire\LaporanToko::TAB as $k)
            <button type="button" wire:click="pilihTab('{{ $k }}')" @class(['-mb-px border-b-2 px-3 py-2 text-sm font-medium', 'border-primary-600 text-primary-600' => $tab === $k, 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200' => $tab !== $k]) data-tab="{{ $k }}">{{ $t('tab_'.$k) }}</button>
        @endforeach
    </nav>

    @if ($tab === 'penjualan')
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dk::stat-card variant="primary" :label="$t('omzet')" :value="$rp($ringkasan['omzet'])" icon="banknote" data-omzet />
            <x-dk::stat-card variant="success" :label="$t('bersih')" :value="$rp($ringkasan['bersih'])" icon="wallet" />
            <x-dk::stat-card variant="info" :label="$t('transaksi')" :value="number_format($ringkasan['transaksi'], 0, ',', '.')" icon="receipt" data-transaksi />
            <x-dk::stat-card variant="secondary" :label="$t('rata')" :value="$rp($ringkasan['rata'])" icon="calculator" />
        </div>
        <div class="grid gap-4 lg:grid-cols-3">
            <x-dk::card :title="$t('grafik_harian')" class="lg:col-span-2" data-help="{{ $t('help.grafik') }}">
                <x-dk::chart type="line" :height="260" :label="$t('grafik_harian')"
                             :labels="array_map(fn ($h) => \Illuminate\Support\Carbon::parse($h['tanggal'])->translatedFormat('j M'), $harian)"
                             :series="[['name' => $t('omzet'), 'data' => array_column($harian, 'omzet'), 'fill' => true]]"
                             wire:key="grafik-{{ $dari }}-{{ $sampai }}-{{ $kanal }}" />
            </x-dk::card>
            <x-dk::card :title="$t('per_kanal')">
                <x-dk::chart type="doughnut" :height="200" :label="$t('per_kanal')" :labels="array_map(fn ($k) => $t('kanal_'.$k['kanal']), $kanalData)"
                             :series="[['name' => $t('omzet'), 'data' => array_column($kanalData, 'omzet')]]" wire:key="kanal-{{ $dari }}-{{ $sampai }}" />
                <dl class="mt-3 space-y-1 text-sm">
                    @foreach ($kanalData as $k)<div class="flex justify-between"><dt class="text-gray-500">{{ $t('kanal_'.$k['kanal']) }} ({{ $k['transaksi'] }})</dt><dd>{{ $rp($k['omzet']) }}</dd></div>@endforeach
                </dl>
            </x-dk::card>
        </div>
        <x-dk::card :title="$t('rincian')">
            <dl class="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-5">
                @foreach (['diskon', 'pajak', 'ongkir', 'retur'] as $k)<div class="flex justify-between"><dt class="text-gray-500">{{ $t($k) }}</dt><dd>{{ $rp($ringkasan[$k]) }}</dd></div>@endforeach
            </dl>
            <p class="mt-3 text-xs text-gray-500">{{ $t('catatan_hitung') }}</p>
        </x-dk::card>
    @else
        @if ($tab === 'stok')
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-dk::stat-card variant="primary" :label="$t('unit')" :value="number_format($stok['unit'], 0, ',', '.')" icon="package" />
                <x-dk::stat-card variant="warning" :label="$t('menipis')" :value="$stok['menipis']" icon="triangle-alert" />
                <x-dk::stat-card variant="danger" :label="$t('habis')" :value="$stok['habis']" icon="circle-x" />
                <x-dk::stat-card variant="success" :label="$t('nilai_stok')" :value="$rp($stok['nilai'])" icon="banknote" />
            </div>
        @endif
        <x-dk::card :title="$t('tab_'.$tab)" data-help="{{ $t('help.'.$tab) }}">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-laporan-tabel>
                    <thead><tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">@foreach ($kolom as $i => $k)<th @class(['px-2 py-2 font-medium', 'text-end' => $i > 0, 'text-start' => $i === 0])>{{ $k }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse ($baris as $r)
                            <tr class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                                @foreach ($r as $i => $v)<td @class(['px-2 py-1.5', 'text-end tabular-nums' => $i > 0])>{{ $v === null ? '—' : (in_array($i, $uang, true) ? $rp($v) : $v) }}</td>@endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($kolom) }}" class="px-2 py-6 text-center text-gray-500">{{ $t('kosong') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-dk::card>
    @endif
</div>
