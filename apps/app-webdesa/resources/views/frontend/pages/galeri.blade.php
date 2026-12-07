{{-- Fallback gallery (theme contract: theme::pages.galeri). Vars: $album (judul, url, sampul, jumlah, tanggal), $video (judul, embed, gambar, url). --}}
@extends(theme_layout($layout ?? null, 'galeri'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_galeri') }}</h1>
    <h2>{{ __('desa::desa.situs.album_foto') }}</h2>
    <div class="fb-grid">
        @forelse ($album as $a)
            <a href="{{ $a['url'] }}" data-album>@if ($a['sampul'])<img src="{{ $a['sampul'] }}" alt="" loading="lazy">@endif<strong>{{ $a['judul'] }}</strong><br>
                <span class="fb-meta">{{ trans_choice('desa::desa.situs.jumlah_foto', $a['jumlah'], ['n' => $a['jumlah']]) }}@if ($a['tanggal']) · {{ $a['tanggal'] }}@endif</span></a>
        @empty
            <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
        @endforelse
    </div>
    @if ($video)
        <h2>{{ __('desa::desa.situs.video') }}</h2>
        <div class="fb-grid" data-video>
            @foreach ($video as $v)<div><iframe src="{{ $v['embed'] }}" title="{{ $v['judul'] }}" style="inline-size:100%;aspect-ratio:16/9;border:0" loading="lazy" allowfullscreen></iframe><strong>{{ $v['judul'] }}</strong></div>@endforeach
        </div>
    @endif
@endsection
