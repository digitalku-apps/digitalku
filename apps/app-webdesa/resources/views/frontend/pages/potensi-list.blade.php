{{-- Fallback potential list (theme contract: theme::pages.potensi-list). Vars: $potensi (judul, url, ringkasan, gambar, kategori), $kategori (nama, ikon, aktif, url), $semua_url, $halaman. --}}
@extends(theme_layout($layout ?? null, 'potensi-list'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_potensi') }}</h1>
    @if ($kategori)
        <nav class="fb-nav" data-potensi-kategori><a href="{{ $semua_url }}">{{ __('desa::desa.situs.semua') }}</a>@foreach ($kategori as $k)<a href="{{ $k['url'] }}" @if ($k['aktif']) aria-current="page" style="font-weight:700" @endif>{{ $k['nama'] }}</a>@endforeach</nav>
    @endif
    <div class="fb-grid">
        @forelse ($potensi as $p)
            <article data-potensi>@if ($p['gambar'])<img src="{{ $p['gambar'] }}" alt="" loading="lazy">@endif
                @if ($p['kategori'])<div class="fb-meta">{{ $p['kategori']['nama'] }}</div>@endif
                <h2 style="font-size:1.1rem;margin:.25rem 0"><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h2>
                @if ($p['ringkasan'])<p style="margin:0">{{ $p['ringkasan'] }}</p>@endif</article>
        @empty
            <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
        @endforelse
    </div>
    @include('frontend.partials.pagination')
@endsection
