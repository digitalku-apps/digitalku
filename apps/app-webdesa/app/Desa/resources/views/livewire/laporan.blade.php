@php
    $t = fn (string $k, array $r = []) => __('desa::desa.laporan.'.$k, $r);
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $hari = fn ($v) => $v === null ? '—' : $t('hari', ['n' => number_format((float) $v, 1, ',', '.')]);
    $input = 'rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900';
@endphp
<div class="space-y-4" data-laporan="{{ $tab }}">
    <div class="flex flex-wrap items-end gap-3" data-help="{{ $t('help.filter') }}">
        <label class="text-sm">{{ $t('dari') }}<br><input type="date" wire:model.live="dari" class="{{ $input }}"></label>
        <label class="text-sm">{{ $t('sampai') }}<br><input type="date" wire:model.live="sampai" class="{{ $input }}"></label>
        <div class="flex flex-wrap gap-1">
            @foreach (['30', 'bulan', 'bulan_lalu', 'tahun'] as $p)
                <button type="button" wire:click="periode('{{ $p }}')" class="rounded-lg border border-gray-300 px-2.5 py-2 text-xs hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">{{ $t('preset_'.$p) }}</button>
            @endforeach
        </div>
        @if ($bisaEkspor)
            <x-dk::button variant="outline" icon="download" wire:click="ekspor" class="ms-auto" data-laporan-ekspor>{{ $t('ekspor') }}</x-dk::button>
        @endif
    </div>

    @if (count($tabs) > 1)
        <nav class="flex flex-wrap gap-1 border-b border-gray-200 dark:border-gray-800">
            @foreach ($tabs as $k)
                <button type="button" wire:click="pilihTab('{{ $k }}')" @class(['-mb-px border-b-2 px-3 py-2 text-sm font-medium', 'border-primary-600 text-primary-600' => $tab === $k, 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200' => $tab !== $k]) data-tab="{{ $k }}">{{ $t('tab_'.$k) }}</button>
            @endforeach
        </nav>
    @endif

    @if ($tab === 'ringkasan')
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-help="{{ $t('help.ringkasan') }}">
            <x-dk::stat-card variant="primary" icon="file-text" :label="$t('surat_masuk')" :value="$n($ringkasan['surat_masuk'])" data-ringkasan-surat />
            <x-dk::stat-card variant="success" icon="file-check" :label="$t('surat_selesai')" :value="$n($ringkasan['surat_selesai'])"
                             :trend-label="$t('rata_rata', ['nilai' => $hari($ringkasan['surat_rata_hari'])])" />
            <x-dk::stat-card variant="info" icon="message-square-warning" :label="$t('pengaduan_masuk')" :value="$n($ringkasan['pengaduan_masuk'])"
                             :trend-label="$t('rata_tanggapan', ['nilai' => $hari($ringkasan['pengaduan_rata_hari'])])" data-ringkasan-pengaduan />
            <x-dk::stat-card variant="accent" icon="newspaper" :label="$t('kabar_terbit')" :value="$n($ringkasan['kabar_terbit'])" />
        </div>
        <x-dk::card :title="$t('grafik_harian')" data-help="{{ $t('help.grafik') }}">
            <x-dk::chart type="line" :height="260" :label="$t('grafik_harian')"
                         :labels="array_map(fn ($h) => \Illuminate\Support\Carbon::parse($h['tanggal'])->translatedFormat('j M'), $harian)"
                         :series="[['name' => $t('surat_masuk'), 'data' => array_column($harian, 'surat'), 'fill' => true], ['name' => $t('pengaduan_masuk'), 'data' => array_column($harian, 'pengaduan')]]"
                         wire:key="grafik-{{ $dari }}-{{ $sampai }}" />
        </x-dk::card>
    @else
        <x-dk::card :title="$t('tab_'.$tab)" data-help="{{ $t('help.'.$tab) }}">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-laporan-tabel>
                    <thead><tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">@foreach ($kolom as $i => $k)<th @class(['px-2 py-2 font-medium', 'text-end' => is_int($baris[0][$i] ?? null) || is_float($baris[0][$i] ?? null), 'text-start' => ! is_int($baris[0][$i] ?? null) && ! is_float($baris[0][$i] ?? null)])>{{ $k }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse ($baris as $r)
                            <tr class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                                @foreach ($r as $v)<td @class(['px-2 py-1.5', 'text-end tabular-nums' => is_int($v) || is_float($v)])>{{ $v === null ? '—' : (is_int($v) ? $n($v) : (is_float($v) ? number_format($v, 1, ',', '.') : $v)) }}</td>@endforeach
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
