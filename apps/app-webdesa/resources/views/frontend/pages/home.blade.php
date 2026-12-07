{{-- Fallback home (theme contract: theme::pages.home). Vars: $sambutan, $kabar (cards), $pengumuman, $agenda — see theme README. --}}
@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <h1>{{ __('desa::desa.situs.selamat_datang', ['jenis' => $desa['jenis_label'], 'nama' => $desa['nama']]) }}</h1>
    @if ($desa['wilayah'])<p class="fb-meta">{{ $desa['wilayah'] }}</p>@endif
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
    @if ($agenda)
        <section data-home-agenda>
            <h2>{{ __('desa::desa.situs.agenda_mendatang') }}</h2>
            @foreach ($agenda as $a)<p><strong>{{ $a['judul'] }}</strong><br><span class="fb-meta">{{ $a['mulai'] }}@if ($a['lokasi']) · {{ $a['lokasi'] }}@endif</span></p>@endforeach
        </section>
    @endif
@endsection
