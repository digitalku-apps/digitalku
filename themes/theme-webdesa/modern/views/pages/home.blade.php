@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <section class="wd-hero" data-home-hero>
        <div class="wd-hero-inner">
            <p class="wd-hero-kicker">{{ $desa['jenis_label'] }} · {{ $desa['wilayah'] ?? $desa['nama'] }}</p>
            <h1 class="wd-hero-title">{{ theme_option('hero_judul') ?: __('desa::desa.situs.selamat_datang', ['jenis' => $desa['jenis_label'], 'nama' => $desa['nama']]) }}</h1>
            <div class="wd-hero-actions">
                <a href="{{ $desa['tautan']['layanan'] }}" class="wd-btn">{{ __('desa::desa.situs.ajukan_surat') }}</a>
                <a href="{{ $desa['tautan']['profil'] }}" class="wd-btn wd-btn-ghost">{{ __('desa::desa.situs.menu_profil') }}</a>
            </div>
        </div>
        @if ($gambar = theme_option('hero_gambar') ?: $foto_kantor)
            <img src="{{ $gambar }}" alt="" class="wd-hero-img">
        @else
            <span class="wd-hero-img wd-hero-img-kosong" aria-hidden="true">@include('theme::partials.icon', ['i' => 'leaf'])</span>
        @endif
    </section>

    @if ($statistik)
        <section class="wd-stats" data-home-statistik>
            <div class="wd-stat"><b>{{ number_format($statistik['penduduk'], 0, ',', '.') }}</b>{{ __('desa::desa.statistik.ringkasan_penduduk') }}</div>
            <div class="wd-stat"><b>{{ number_format($statistik['kk'], 0, ',', '.') }}</b>{{ __('desa::desa.statistik.ringkasan_kk') }}</div>
            <div class="wd-stat"><b>{{ number_format($statistik['laki'], 0, ',', '.') }}</b>{{ __('desa::desa.statistik.ringkasan_laki') }}</div>
            <div class="wd-stat"><b>{{ number_format($statistik['perempuan'], 0, ',', '.') }}</b>{{ __('desa::desa.statistik.ringkasan_perempuan') }}</div>
            <a href="{{ $statistik['url'] }}" class="wd-btn wd-btn-light">{{ __('desa::desa.situs.lihat_statistik') }}</a>
        </section>
    @endif

    @if ($layanan)
        <section class="wd-section wd-layanan" data-home-layanan aria-label="{{ __('desa::desa.situs.layanan_cepat') }}">
            @foreach ($layanan as $l)
                <a href="{{ $l['url'] }}" class="wd-layanan-item" data-layanan="{{ $l['kunci'] }}">
                    <span class="wd-layanan-icon">@include('theme::partials.icon', ['i' => $l['ikon']])</span>
                    <span>{{ $l['label'] }}</span>
                </a>
            @endforeach
        </section>
    @endif

    <div class="wd-split">
        <div>
            @if ($sambutan && $desa['kepala_desa'])
                <section class="wd-section wd-sambutan" data-home-sambutan>
                    @if ($desa['kepala_desa']['foto'])<img src="{{ $desa['kepala_desa']['foto'] }}" alt="{{ $desa['kepala_desa']['nama'] }}" class="wd-sambutan-foto" loading="lazy">@endif
                    <div>
                        <h2>{{ __('desa::desa.situs.sambutan', ['jabatan' => $desa['kepala_desa']['jabatan']]) }}</h2>
                        <div class="wd-prose">{{ $sambutan }}</div>
                        <p class="wd-sambutan-nama">{{ $desa['kepala_desa']['nama'] }}<span>{{ $desa['kepala_desa']['jabatan'] }}</span></p>
                    </div>
                </section>
            @endif

            @if ($kabar)
                <section class="wd-section" data-home-kabar>
                    <div class="wd-section-head"><h2>{{ __('desa::desa.situs.kabar_terbaru') }}</h2><a href="{{ $desa['tautan']['kabar'] }}">{{ __('desa::desa.situs.semua_kabar') }} →</a></div>
                    <div class="wd-cards">@foreach ($kabar as $k)@include('theme::partials.kabar-card', ['k' => $k])@endforeach</div>
                </section>
            @endif
        </div>

        <aside class="wd-aside">
            @if ($pengumuman)
                <section class="wd-box" data-home-pengumuman>
                    <h2 class="wd-box-title">@include('theme::partials.icon', ['i' => 'megaphone']){{ __('desa::desa.situs.menu_pengumuman') }}</h2>
                    @foreach ($pengumuman as $p)
                        <a href="{{ $desa['tautan']['pengumuman'] }}#pengumuman-{{ $p['id'] }}" class="wd-box-item"><strong>{{ $p['judul'] }}</strong><span class="wd-meta">{{ $p['mulai'] }}</span></a>
                    @endforeach
                </section>
            @endif
            @if ($agenda)
                <section class="wd-box" data-home-agenda>
                    <h2 class="wd-box-title">@include('theme::partials.icon', ['i' => 'calendar']){{ __('desa::desa.situs.agenda_mendatang') }}</h2>
                    @foreach ($agenda as $a)
                        <div class="wd-agenda">
                            <span class="wd-agenda-date"><b>{{ $a['hari'] }}</b>{{ $a['bulan'] }}</span>
                            <span><strong>{{ $a['judul'] }}</strong>@if ($a['lokasi'])<span class="wd-meta">@include('theme::partials.icon', ['i' => 'map-pin']){{ $a['lokasi'] }}</span>@endif</span>
                        </div>
                    @endforeach
                    <a href="{{ $desa['tautan']['agenda'] }}" class="wd-box-more">{{ __('desa::desa.situs.lihat_semua') }} →</a>
                </section>
            @endif
        </aside>
    </div>

    @if ($potensi)
        <section class="wd-section" data-home-potensi>
            <div class="wd-section-head"><h2>{{ __('desa::desa.situs.potensi_desa') }}</h2><a href="{{ $desa['tautan']['potensi'] }}">{{ __('desa::desa.situs.lihat_semua') }} →</a></div>
            <div class="wd-cards wd-cards-3">
                @foreach ($potensi as $p)
                    <a href="{{ $p['url'] }}" class="wd-tile">
                        @if ($p['gambar'])<img src="{{ $p['gambar'] }}" alt="" loading="lazy">@endif
                        <span class="wd-tile-body">@if ($p['kategori'])<span class="wd-chip">{{ $p['kategori']['nama'] }}</span>@endif<strong>{{ $p['judul'] }}</strong></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($galeri)
        <section class="wd-section" data-home-galeri>
            <div class="wd-section-head"><h2>{{ __('desa::desa.situs.menu_galeri') }}</h2><a href="{{ $desa['tautan']['galeri'] }}">{{ __('desa::desa.situs.lihat_semua') }} →</a></div>
            <div class="wd-galeri">@foreach ($galeri as $g)<a href="{{ $g['album_url'] }}"><img src="{{ $g['url'] }}" alt="{{ $g['keterangan'] ?? $g['album'] }}" loading="lazy"></a>@endforeach</div>
        </section>
    @endif
@endsection
