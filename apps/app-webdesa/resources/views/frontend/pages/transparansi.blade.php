{{-- Fallback APBDes page (theme contract: theme::pages.transparansi). Vars: $apbdes (tahun, status, status_label, nomor_perdes, tanggal_penetapan, keterangan) or null,
     $tahun (tahun, aktif, url), $ringkasan, $grafik (label, anggaran_label, realisasi_label, persen, persen_label, lebar_anggaran, lebar_realisasi), $rincian (jenis, label, anggaran_label, realisasi_label, kelompok → baris), $dokumen_url. --}}
@extends(theme_layout($layout ?? null, 'transparansi'))

@section('content')
    <h1>{{ __('desa::desa.situs.apbdes_judul') }}@if ($apbdes) {{ $apbdes['tahun'] }}@endif</h1>
    @if (count($tahun) > 1)
        <nav class="fb-nav" data-apbdes-tahun>@foreach ($tahun as $t)<a href="{{ $t['url'] }}" @if ($t['aktif']) aria-current="page" style="font-weight:700" @endif>{{ $t['tahun'] }}</a>@endforeach</nav>
    @endif
    <p><a href="{{ $dokumen_url }}">{{ __('desa::desa.situs.dokumen_publik') }} →</a></p>

    @if (! $apbdes)
        <p class="fb-meta" data-apbdes-kosong>{{ __('desa::desa.situs.apbdes_kosong') }}</p>
    @else
        <p class="fb-meta">{{ $apbdes['status_label'] }}@if ($apbdes['nomor_perdes']) · {{ $apbdes['nomor_perdes'] }}@endif @if ($apbdes['tanggal_penetapan']) · {{ $apbdes['tanggal_penetapan'] }}@endif</p>
        @if ($apbdes['keterangan'])<p>{{ $apbdes['keterangan'] }}</p>@endif

        <div class="fb-grid" data-apbdes-ringkasan>
            @foreach (['pendapatan', 'belanja'] as $k)
                <div style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.75rem 1rem">
                    <div class="fb-meta">{{ __('desa::desa.apbdes.jenis_'.$k) }}</div>
                    <strong style="font-size:1.25rem">{{ $ringkasan[$k]['anggaran_label'] }}</strong>
                    <div class="fb-meta">{{ __('desa::desa.situs.realisasi') }}: {{ $ringkasan[$k]['realisasi_label'] }}@if ($ringkasan[$k]['persen'] !== null) ({{ $ringkasan[$k]['persen_label'] }})@endif</div>
                </div>
            @endforeach
            <div style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.75rem 1rem" data-apbdes-surplus>
                <div class="fb-meta">{{ __($ringkasan['surplus'] >= 0 ? 'desa::desa.situs.surplus' : 'desa::desa.situs.defisit') }}</div>
                <strong style="font-size:1.25rem">{{ $ringkasan['surplus_label'] }}</strong>
                <div class="fb-meta">{{ __('desa::desa.situs.pembiayaan_netto') }}: {{ $ringkasan['pembiayaan_netto'] < 0 ? '−' : '' }}{{ $ringkasan['pembiayaan_netto_label'] }}</div>
            </div>
        </div>

        @if ($grafik)
            <h2>{{ __('desa::desa.situs.belanja_per_bidang') }}</h2>
            <div data-apbdes-grafik>
                @foreach ($grafik as $g)
                    <div style="margin-block-end:.75rem">
                        <div>{{ $g['label'] }} <span class="fb-meta">— {{ $g['anggaran_label'] }}@if ($g['persen'] !== null) · {{ __('desa::desa.situs.realisasi') }} {{ $g['persen_label'] }}@endif</span></div>
                        <div style="background:#e5e7eb;border-radius:4px;block-size:.75rem;inline-size:{{ $g['lebar_anggaran'] }}%;position:relative">
                            <div style="background:#16a34a;border-radius:4px;block-size:100%;inline-size:{{ $g['lebar_anggaran'] > 0 ? min(100, round($g['lebar_realisasi'] / $g['lebar_anggaran'] * 100, 1)) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <h2>{{ __('desa::desa.situs.rincian') }}</h2>
        <div style="overflow-x:auto">
            <table data-apbdes-rincian style="inline-size:100%">
                <thead><tr><th>{{ __('desa::desa.apbdes.uraian') }}</th><th style="text-align:end">{{ __('desa::desa.apbdes.anggaran') }}</th><th style="text-align:end">{{ __('desa::desa.apbdes.realisasi') }}</th></tr></thead>
                <tbody>
                    @foreach ($rincian as $j)
                        <tr style="background:#f3f4f6"><th>{{ $j['label'] }}</th><th style="text-align:end">{{ $j['anggaran_label'] }}</th><th style="text-align:end">{{ $j['realisasi_label'] }}</th></tr>
                        @foreach ($j['kelompok'] as $k)
                            <tr><td style="font-weight:600">{{ $k['nama'] }}</td><td style="text-align:end">{{ $k['anggaran_label'] }}</td><td style="text-align:end">{{ $k['realisasi_label'] }}</td></tr>
                            @foreach ($k['baris'] as $b)
                                <tr><td style="padding-inline-start:1.5rem">@if ($b['kode'])<span class="fb-meta">{{ $b['kode'] }}</span> @endif{{ $b['uraian'] }}</td>
                                    <td style="text-align:end">{{ $b['anggaran_label'] }}</td><td style="text-align:end">{{ $b['realisasi_label'] }}</td></tr>
                            @endforeach
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
