{{-- Fallback potential page (theme contract: theme::pages.potensi). Vars: $potensi (card + isi, galeri, lokasi, peta_url). --}}
@extends(theme_layout($layout ?? null, 'potensi'))

@section('content')
    <article data-potensi-detail>
        @if ($potensi['kategori'])<div class="fb-meta">{{ $potensi['kategori']['nama'] }}</div>@endif
        <h1>{{ $potensi['judul'] }}</h1>
        @if ($potensi['lokasi'])<p class="fb-meta">{{ $potensi['lokasi'] }}@if ($potensi['peta_url']) · <a href="{{ $potensi['peta_url'] }}" target="_blank" rel="noopener">{{ __('desa::desa.situs.lihat_peta') }}</a>@endif</p>@endif
        @if ($potensi['gambar'])<img src="{{ $potensi['gambar'] }}" alt="">@endif
        {{ $potensi['isi'] }}
        @if ($potensi['galeri'])
            <div class="fb-grid" data-potensi-galeri>@foreach ($potensi['galeri'] as $g)<figure style="margin:0"><img src="{{ $g['url'] }}" alt="{{ $g['keterangan'] ?? '' }}" loading="lazy">@if ($g['keterangan'])<figcaption class="fb-meta">{{ $g['keterangan'] }}</figcaption>@endif</figure>@endforeach</div>
        @endif
    </article>
@endsection
