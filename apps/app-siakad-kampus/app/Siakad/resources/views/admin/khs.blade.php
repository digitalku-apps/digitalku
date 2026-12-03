@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.nilai.'.$k, $r);
    $base = $own ? route('dk.siakad.admin.khs') : route('dk.siakad.admin.nilai.mahasiswa.khs', $mahasiswa->id);
@endphp
<x-dk::layouts.admin :title="$t('khs').($own ? '' : ' — '.$mahasiswa->nama)" :description="$mahasiswa->nim.' · '.$mahasiswa->prodi?->label()"
                     :breadcrumbs="[__('siakad::siakad.menu.group') => null, $t('khs') => null]">
    @if ($semester === null)
        <x-dk::empty-state icon="file-text" :title="$t('khs_empty')" />
    @else
        <div class="space-y-6" data-siakad-khs>
            @if (($edomBelum ?? 0) > 0)
                <x-dk::alert variant="warning" icon="message-square-heart" data-siakad-edom-required>
                    {{ __('siakad::siakad.edom.required_notice', ['count' => $edomBelum]) }}
                    <a href="{{ route('dk.siakad.admin.edom.isi') }}" class="font-semibold underline">{{ __('siakad::siakad.edom.fill_now') }}</a>
                </x-dk::alert>
            @endif
            <x-dk::card>
                <form method="get" action="{{ $base }}" class="flex flex-wrap items-end gap-3" data-help="{{ $t('help.semester') }}">
                    <x-dk::field :label="__('siakad::siakad.semester.title')" for="sia-khs-sem">
                        <select id="sia-khs-sem" name="semester" class="dk-input" onchange="this.form.submit()">
                            @foreach ($semesters as $s)<option value="{{ $s->id }}" @selected($s->id === $semester->id)>{{ $s->name() }}</option>@endforeach
                        </select>
                    </x-dk::field>
                    <x-dk::button variant="outline" icon="printer" :href="$base.'?semester='.$semester->id.'&cetak=1'" target="_blank">{{ $t('print') }}</x-dk::button>
                    @unless ($own)<x-dk::button variant="ghost" icon="scroll-text" :href="route('dk.siakad.admin.nilai.mahasiswa.transkrip', $mahasiswa->id)">{{ $t('transkrip') }}</x-dk::button>@endunless
                </form>
            </x-dk::card>
            <div class="grid gap-4 sm:grid-cols-3" data-help="{{ $t('help.stats') }}">
                <x-dk::stat-card variant="primary" label="IPS" :value="$ips['ip'] ?? '—'" icon="trending-up" />
                <x-dk::stat-card variant="accent" label="IPK" :value="$ipk['ipk'] ?? '—'" icon="award" />
                <x-dk::stat-card variant="info" :label="$t('sks_lulus')" :value="$ipk['sks']" icon="sigma" />
            </div>
            <div data-help="{{ $t('help.khs_table') }}">@include('siakad::admin.partials.khs-table')</div>
        </div>
    @endif
</x-dk::layouts.admin>
