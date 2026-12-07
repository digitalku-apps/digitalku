{{-- Fallback album (theme contract: theme::pages.album). Vars: $album (judul, deskripsi, tanggal, foto: url, keterangan), $kembali. --}}
@extends(theme_layout($layout ?? null, 'album'))

@section('content')
    <p><a href="{{ $kembali }}">← {{ __('desa::desa.situs.menu_galeri') }}</a></p>
    <h1 data-album-detail>{{ $album['judul'] }}</h1>
    @if ($album['tanggal'])<p class="fb-meta">{{ $album['tanggal'] }}</p>@endif
    @if ($album['deskripsi'])<p>{{ $album['deskripsi'] }}</p>@endif
    <div class="fb-grid">
        @foreach ($album['foto'] as $f)<figure style="margin:0"><a href="{{ $f['url'] }}" target="_blank" rel="noopener"><img src="{{ $f['url'] }}" alt="{{ $f['keterangan'] ?? '' }}" loading="lazy"></a>@if ($f['keterangan'])<figcaption class="fb-meta">{{ $f['keterangan'] }}</figcaption>@endif</figure>@endforeach
    </div>
@endsection
