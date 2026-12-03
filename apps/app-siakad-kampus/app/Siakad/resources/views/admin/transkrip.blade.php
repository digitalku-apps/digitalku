@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.nilai.'.$k, $r);
    $print = ($own ? route('dk.siakad.admin.transkrip') : route('dk.siakad.admin.nilai.mahasiswa.transkrip', $mahasiswa->id)).'?cetak=1';
@endphp
<x-dk::layouts.admin :title="$t('transkrip').($own ? '' : ' — '.$mahasiswa->nama)" :description="$mahasiswa->nim.' · '.$mahasiswa->prodi?->label()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, $t('transkrip') => null]">
    <x-slot:actions>
        <x-dk::button variant="outline" icon="printer" :href="$print" target="_blank" data-help="{{ $t('help.print') }}">{{ $t('print') }}</x-dk::button>
    </x-slot:actions>
    <div class="space-y-6" data-siakad-transkrip>
        @if (($edomBelum ?? 0) > 0)
            <x-dk::alert variant="warning" icon="message-square-heart" data-siakad-edom-required>
                {{ __('siakad::siakad.edom.required_notice_transkrip', ['count' => $edomBelum]) }}
                <a href="{{ route('dk.siakad.admin.edom.isi') }}" class="font-semibold underline">{{ __('siakad::siakad.edom.fill_now') }}</a>
            </x-dk::alert>
        @endif
        <div class="grid gap-4 sm:grid-cols-3" data-help="{{ $t('help.transkrip_stats') }}">
            <x-dk::stat-card variant="primary" label="IPK" :value="$ipk['ipk'] ?? '—'" icon="award" />
            <x-dk::stat-card variant="accent" :label="$t('sks_lulus')" :value="$ipk['sks']" icon="sigma" />
            <x-dk::stat-card variant="info" :label="$t('courses')" :value="$rows->count()" icon="book-open" />
        </div>
        <x-dk::card :padding="false" data-help="{{ $t('help.transkrip_table') }}">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.matakuliah.kode') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.matakuliah.title') }}</th>
                            <th class="px-4 py-2 text-end">SKS</th>
                            <th class="px-4 py-2 text-center">{{ $t('letter') }}</th>
                            <th class="px-4 py-2 text-end">{{ $t('weight_point') }}</th>
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.semester.title') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($rows as $r)
                            <tr @class(['text-danger-700 dark:text-danger-400' => ! $r->lulus])>
                                <td class="px-4 py-2 font-mono text-xs">{{ $r->kode }}</td>
                                <td class="px-4 py-2">{{ $r->namaLokal() }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $r->sks }}</td>
                                <td class="px-4 py-2 text-center font-semibold">{{ $r->nilai_huruf }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ number_format($r->bobot, 2) }}</td>
                                <td class="px-4 py-2 text-xs text-gray-500">{{ $r->semester_kode }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">{{ $t('transkrip_empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="border-t border-gray-100 px-4 py-2 text-xs text-gray-500 dark:border-gray-800">{{ $t('rule_'.$aturan) }} {{ $hanyaLulus ? $t('only_passed_note') : $t('all_graded_note') }}</p>
        </x-dk::card>
    </div>
</x-dk::layouts.admin>
