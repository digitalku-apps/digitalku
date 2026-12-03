@php
    $t = fn (string $k, array $x = []) => __('siakad::siakad.keuangan.'.$k, $x);
    $rp = fn ($n) => \App\Siakad\Keuangan\Kasir::rupiah($n);
    $period = \Illuminate\Support\Carbon::parse($filters['dari'])->translatedFormat('j M Y').' – '.\Illuminate\Support\Carbon::parse($filters['sampai'])->translatedFormat('j M Y');
@endphp
<div class="space-y-4" data-siakad-report-summary>
    <div class="grid gap-4 sm:grid-cols-2" data-help="{{ $t('report.help_total') }}">
        <x-dk::stat-card variant="primary" :label="$t('report.total', ['period' => $period])" :value="$rp($r['total'])" icon="banknote" variant="success" />
        <x-dk::stat-card variant="accent" :label="$t('report.count')" :value="$r['count']" icon="receipt" />
    </div>
    <div class="grid gap-4 lg:grid-cols-3" data-help="{{ $t('report.help_breakdown') }}">
        @foreach (['prodi' => __('siakad::siakad.prodi.title'), 'jenis' => $t('jenis'), 'metode' => $t('method')] as $key => $title)
            <x-dk::card :title="$t('report.by', ['what' => $title])" :padding="false">
                <table class="w-full text-sm" data-siakad-report-{{ $key }}>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($r[$key] as $row)
                            <tr>
                                <td class="px-4 py-2">{{ $row['label'] }} <span class="text-xs text-gray-500">({{ $row['count'] }})</span></td>
                                <td class="px-4 py-2 text-end font-medium tabular-nums">{{ $rp($row['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td class="px-4 py-4 text-center text-gray-500">{{ $t('report.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </x-dk::card>
        @endforeach
    </div>
</div>
