@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.tracer.'.$k, $r);
    $pct = fn ($v) => $v !== null ? number_format((float) $v, 1, ',', '.').'%' : '—';
    $maxStatus = max(1, ...array_values($r['status']));
    $maxSesuai = max(1, ...array_values($r['kesesuaian']));
@endphp
<div class="space-y-6" data-siakad-tracer-rekap>
    <div class="flex flex-wrap gap-3">
        <select wire:model.live="prodi" class="dk-input w-auto" aria-label="{{ __('siakad::siakad.prodi.title') }}">
            <option value="">{{ __('siakad::siakad.prodi.title') }}: {{ $t('all') }}</option>
            @foreach ($prodiOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
        </select>
        <select wire:model.live="tahun" class="dk-input w-auto" aria-label="{{ $t('tahun_lulus') }}">
            <option value="">{{ $t('tahun_lulus') }}: {{ $t('all') }}</option>
            @foreach ($tahunOptions as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
        </select>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-help="{{ $t('help.indicators') }}">
        <x-dk::stat-card variant="primary" :label="$t('respon_rate')" :value="$pct($r['respon_rate'])" icon="users" :trend-label="$t('of_alumni', ['n' => $r['responden'], 'total' => $r['alumni']])" data-siakad-tracer-response />
        <x-dk::stat-card variant="success" :label="$t('terserap')" :value="$pct($r['terserap'])" icon="briefcase" :trend-label="$t('terserap_help')" />
        <x-dk::stat-card variant="accent" :label="$t('tunggu_rata')" :value="$r['tunggu_rata'] !== null ? $t('months', ['n' => number_format($r['tunggu_rata'], 1, ',', '.')]) : '—'" icon="hourglass" :trend-label="$t('tunggu_6', ['pct' => $pct($r['tunggu_6'])])" />
        <x-dk::stat-card variant="info" :label="$t('sesuai')" :value="$pct($r['sesuai'])" icon="target" :trend-label="$t('sesuai_help')" />
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <x-dk::card :title="$t('field.status')">
            @if ($r['responden'] === 0)
                <p class="text-sm text-gray-500">{{ $t('no_data') }}</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($r['status'] as $s => $n)
                        <li data-siakad-tracer-status="{{ $s }}">
                            <div class="flex justify-between"><span>{{ $t('status_list.'.$s) }}</span><span class="tabular-nums">{{ $n }}</span></div>
                            <div class="mt-1 h-2 rounded-full bg-gray-100 dark:bg-gray-800"><div class="h-2 rounded-full bg-primary-500" style="inline-size: {{ round($n * 100 / $maxStatus) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-dk::card>
        <x-dk::card :title="$t('field.kesesuaian')">
            @if (array_sum($r['kesesuaian']) === 0)
                <p class="text-sm text-gray-500">{{ $t('no_data') }}</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($r['kesesuaian'] as $k => $n)
                        <li>
                            <div class="flex justify-between"><span>{{ $t('kesesuaian_list.'.$k) }}</span><span class="tabular-nums">{{ $n }}</span></div>
                            <div class="mt-1 h-2 rounded-full bg-gray-100 dark:bg-gray-800"><div class="h-2 rounded-full bg-success-500" style="inline-size: {{ round($n * 100 / $maxSesuai) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-dk::card>
    </div>
</div>
