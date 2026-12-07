{{-- Fallback UMKM catalogue (theme contract: theme::pages.umkm-list). Vars: $umkm (nama, url, pemilik, kategori, deskripsi, foto, jumlah_produk), $kategori, $semua_url, $halaman. --}}
@extends(theme_layout($layout ?? null, 'umkm-list'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_umkm') }}</h1>
    @if ($kategori)
        <nav class="fb-nav" data-umkm-kategori><a href="{{ $semua_url }}">{{ __('desa::desa.situs.semua') }}</a>@foreach ($kategori as $k)<a href="{{ $k['url'] }}" @if ($k['aktif']) aria-current="page" style="font-weight:700" @endif>{{ $k['nama'] }}</a>@endforeach</nav>
    @endif
    <div class="fb-grid">
        @forelse ($umkm as $u)
            <article data-umkm>@if ($u['foto'])<img src="{{ $u['foto'] }}" alt="" loading="lazy">@endif
                <div class="fb-meta">{{ $u['kategori'] }}</div>
                <h2 style="font-size:1.1rem;margin:.25rem 0"><a href="{{ $u['url'] }}">{{ $u['nama'] }}</a></h2>
                <div class="fb-meta">@if ($u['pemilik']){{ $u['pemilik'] }} · @endif{{ trans_choice('desa::desa.situs.jumlah_produk', $u['jumlah_produk'], ['n' => $u['jumlah_produk']]) }}</div></article>
        @empty
            <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
        @endforelse
    </div>
    @include('frontend.partials.pagination')
@endsection
