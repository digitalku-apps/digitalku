{{-- Fallback home (theme contract: theme::pages.home). Vars: $sambutan, $foto_kantor, $kabar (cards), $pengumuman, $agenda, $statistik, $potensi, $galeri, $layanan — see theme README. --}}
@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <h1>{{ __('desa::desa.situs.selamat_datang', ['jenis' => $desa['jenis_label'], 'nama' => $desa['nama']]) }}</h1>
    @if ($desa['wilayah'])<p class="fb-meta">{{ $desa['wilayah'] }}</p>@endif
    @if ($layanan)
        <nav class="fb-nav" data-home-layanan>@foreach ($layanan as $l)<a href="{{ $l['url'] }}">{{ $l['label'] }}</a>@endforeach</nav>
    @endif
    @if ($sambutan && $desa['kepala_desa'])
        <section data-home-sambutan>
            <h2>{{ __('desa::desa.situs.sambutan', ['jabatan' => $desa['kepala_desa']['jabatan']]) }}</h2>
            {{ $sambutan }}
            <p><strong>{{ $desa['kepala_desa']['nama'] }}</strong></p>
        </section>
    @endif
    @if ($pengumuman)
        <section data-home-pengumuman>
            <h2>{{ __('desa::desa.situs.menu_pengumuman') }}</h2>
            @foreach ($pengumuman as $p)<p><a href="{{ $desa['tautan']['pengumuman'] }}#pengumuman-{{ $p['id'] }}">{{ $p['judul'] }}</a> <span class="fb-meta">{{ $p['mulai'] }}</span></p>@endforeach
        </section>
    @endif
    @if ($kabar)
        <section data-home-kabar>
            <h2>{{ __('desa::desa.situs.kabar_terbaru') }}</h2>
            @foreach ($kabar as $k)@include('frontend.partials.kabar-card', ['k' => $k])@endforeach
            <p><a href="{{ $desa['tautan']['kabar'] }}">{{ __('desa::desa.situs.semua_kabar') }}</a></p>
        </section>
    @endif
    @if ($statistik)
        <section data-home-statistik>
            <h2>{{ __('desa::desa.situs.menu_statistik') }}</h2>
            <p>{{ __('desa::desa.statistik.ringkasan_penduduk') }}: <strong>{{ number_format($statistik['penduduk'], 0, ',', '.') }}</strong> · {{ __('desa::desa.statistik.ringkasan_kk') }}: <strong>{{ number_format($statistik['kk'], 0, ',', '.') }}</strong>
                · <a href="{{ $statistik['url'] }}">{{ __('desa::desa.situs.lihat_statistik') }}</a></p>
        </section>
    @endif
    @if ($potensi)
        <section data-home-potensi>
            <h2>{{ __('desa::desa.situs.menu_potensi') }}</h2>
            <div class="fb-grid">@foreach ($potensi as $p)<a href="{{ $p['url'] }}">@if ($p['gambar'])<img src="{{ $p['gambar'] }}" alt="" loading="lazy">@endif<strong>{{ $p['judul'] }}</strong></a>@endforeach</div>
        </section>
    @endif
    @if ($galeri)
        <section data-home-galeri>
            <h2>{{ __('desa::desa.situs.menu_galeri') }}</h2>
            <div class="fb-grid">@foreach ($galeri as $g)<a href="{{ $g['album_url'] }}"><img src="{{ $g['url'] }}" alt="{{ $g['keterangan'] ?? $g['album'] }}" loading="lazy"></a>@endforeach</div>
        </section>
    @endif
    @if ($agenda)
        <section data-home-agenda>
            <h2>{{ __('desa::desa.situs.agenda_mendatang') }}</h2>
            @foreach ($agenda as $a)<p><strong>{{ $a['judul'] }}</strong><br><span class="fb-meta">{{ $a['mulai'] }}@if ($a['lokasi']) · {{ $a['lokasi'] }}@endif</span></p>@endforeach
        </section>
    @endif
@endsection
