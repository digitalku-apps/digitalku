@php
    $d = app(\App\Siakad\Support\Dasbor::class)->akademik();
    $t = fn (string $k, array $r = []) => __('siakad::siakad.dasbor.'.$k, $r);
    $link = fn (string $route, string $ability) => auth()->user()?->can($ability) && Route::has($route) ? route($route) : null;
    $cards = [
        ['label' => $t('mahasiswa_aktif'), 'value' => $d['mahasiswa'], 'icon' => 'users', 'href' => $link('dk.siakad.admin.mahasiswa', 'siakad.mahasiswa.view'), 'variant' => 'primary'],
        ['label' => $t('dosen_aktif'), 'value' => $d['dosen'], 'icon' => 'user-round-check', 'href' => $link('dk.siakad.admin.dosen', 'siakad.dosen.view'), 'variant' => 'primary'],
        ['label' => $t('kelas_semester'), 'value' => $d['kelas'], 'icon' => 'presentation', 'href' => $link('dk.siakad.admin.kelas', 'siakad.kelas.view'), 'variant' => 'primary'],
        ['label' => $t('krs_menunggu'), 'value' => $d['krs_diajukan'], 'icon' => 'clipboard-list', 'href' => $link('dk.siakad.admin.krs', 'siakad.krs.view'), 'variant' => $d['krs_diajukan'] > 0 ? 'warning' : 'primary'],
    ];
@endphp
<div class="space-y-2" data-siakad-widget="akademik">
    <p class="text-sm text-gray-500">{{ $d['semester'] ? $t('semester', ['semester' => $d['semester']->name()]) : $t('no_semester') }}</p>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $c)
            @if ($c['href'])
                <a href="{{ $c['href'] }}" wire:navigate class="block rounded-xl transition hover:ring-2 hover:ring-primary-200 dark:hover:ring-primary-900">
                    <x-dk::stat-card :label="$c['label']" :value="$c['value']" :icon="$c['icon']" :variant="$c['variant']" />
                </a>
            @else
                <x-dk::stat-card :label="$c['label']" :value="$c['value']" :icon="$c['icon']" :variant="$c['variant']" />
            @endif
        @endforeach
    </div>
    @if ($d['semester'])
        @php $bar = fn (int $done, int $all) => $all > 0 ? min(100, (int) round($done / $all * 100)) : 0; @endphp
        <div class="grid gap-4 pt-2 sm:grid-cols-2" data-siakad-progress>
            @foreach ([[$t('progress_krs', ['done' => $d['krs_disetujui'], 'all' => $d['mahasiswa']]), $bar($d['krs_disetujui'], $d['mahasiswa'])],
                       [$t('progress_nilai', ['done' => $d['nilai_terkunci'], 'all' => $d['kelas']]), $bar($d['nilai_terkunci'], $d['kelas'])]] as [$label, $pct])
                <div>
                    <div class="mb-1 flex justify-between text-xs text-gray-500"><span>{{ $label }}</span><span class="tabular-nums">{{ $pct }}%</span></div>
                    <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800"><div class="h-full rounded-full bg-primary-500" style="width: {{ $pct }}%"></div></div>
                </div>
            @endforeach
        </div>
    @endif
    @if ($d['per_angkatan'] !== [] || $d['per_status'] !== [])
        <div class="grid gap-4 pt-2 lg:grid-cols-2">
            <x-dk::card :title="$t('per_angkatan')" :padding="false" data-siakad-per-angkatan>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                        <tr><th class="px-4 py-2 text-start">{{ __('siakad::siakad.mahasiswa.angkatan') }}</th>
                            <th class="px-4 py-2 text-end">{{ __('siakad::siakad.mahasiswa.status_list.aktif') }}</th>
                            <th class="px-4 py-2 text-end">{{ __('siakad::siakad.mahasiswa.status_list.cuti') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($d['per_angkatan'] as $angkatan => $n)
                            <tr><td class="px-4 py-2">{{ $angkatan }}</td><td class="px-4 py-2 text-end tabular-nums">{{ $n['aktif'] }}</td><td class="px-4 py-2 text-end tabular-nums">{{ $n['cuti'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </x-dk::card>
            <x-dk::card :title="$t('per_status')" data-siakad-per-status>
                <ul class="flex flex-wrap gap-2">
                    @foreach (\App\Siakad\Orang\Models\Mahasiswa::STATUS as $status)
                        @if (($d['per_status'][$status] ?? 0) > 0)
                            <li><x-dk::badge :variant="match ($status) { 'aktif' => 'success', 'cuti' => 'warning', 'lulus' => 'info', default => 'gray' }">{{ __('siakad::siakad.mahasiswa.status_list.'.$status) }} · {{ $d['per_status'][$status] }}</x-dk::badge></li>
                        @endif
                    @endforeach
                </ul>
            </x-dk::card>
        </div>
    @endif
</div>
