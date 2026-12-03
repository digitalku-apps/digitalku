@php
    $d = app(\App\Siakad\Support\Dasbor::class)->mengajar(auth()->user());
    $t = fn (string $k, array $r = []) => __('siakad::siakad.dasbor.'.$k, $r);
@endphp
@if ($d)
    <div class="grid gap-4 lg:grid-cols-[1fr_1fr_2fr]" data-siakad-widget="mengajar">
        <a href="{{ route('dk.siakad.admin.mengajar') }}" wire:navigate class="block rounded-xl transition hover:ring-2 hover:ring-primary-200 dark:hover:ring-primary-900">
            <x-dk::stat-card variant="primary" :label="$t('classes_taught')" :value="$d['kelas']" icon="presentation" />
            @if ($d['belum_dikunci'] > 0)<p class="mt-1 px-1 text-xs text-warning-600">{{ $t('grades_unlocked', ['count' => $d['belum_dikunci']]) }}</p>@endif
            @if ($d['presensi_kosong'] > 0)<p class="mt-1 px-1 text-xs text-danger-600" data-siakad-attendance-missing>{{ $t('attendance_missing', ['count' => $d['presensi_kosong']]) }}</p>@endif
        </a>
        @can('siakad.krs.approve')
            <a href="{{ route('dk.siakad.admin.perwalian') }}" wire:navigate class="block rounded-xl transition hover:ring-2 hover:ring-primary-200 dark:hover:ring-primary-900">
                <x-dk::stat-card :label="$t('advisees_waiting')" :value="$d['perwalian']" icon="clipboard-check" :variant="$d['perwalian'] > 0 ? 'warning' : 'success'" />
            </a>
        @endcan
        @include('siakad::widgets.partials.hari-ini', ['jadwal' => $d['hari_ini']])
    </div>
@endif
