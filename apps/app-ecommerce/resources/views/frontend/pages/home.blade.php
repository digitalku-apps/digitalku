{{-- Fallback home (theme contract: theme::pages.home).
     Vars: $toko (shared, see README), $intro, $kategori: list of {nama, url, gambar|null, jumlah}, $unggulan / $terbaru: list of product cards, $tautan {masuk, akun, produk}. --}}
@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    <h1>{{ $toko['nama'] }}</h1>
    @if ($intro ?? null)<p>{{ $intro }}</p>@endif
    <form method="get" action="{{ $toko['tautan']['cari'] }}" role="search"><input type="search" name="q" placeholder="{{ __('shop::shop.situs.cari_placeholder') }}"> <button type="submit">{{ __('shop::shop.situs.cari') }}</button></form>
    @if ($kategori)
        <h2>{{ __('shop::shop.situs.kategori') }}</h2>
        <ul data-home-kategori>@foreach ($kategori as $k)<li><a href="{{ $k['url'] }}">{{ $k['nama'] }}</a> ({{ $k['jumlah'] }})</li>@endforeach</ul>
    @endif
    @foreach (['unggulan' => $unggulan, 'terbaru' => $terbaru] as $judul => $daftar)
        @if ($daftar)
            <h2>{{ __('shop::shop.situs.'.$judul) }}</h2>
            <ul data-home-{{ $judul }}>@foreach ($daftar as $p)<li><a href="{{ $p['url'] }}">{{ $p['nama'] }}</a> — {{ $p['harga'] }}</li>@endforeach</ul>
        @endif
    @endforeach
    <p><a href="{{ $tautan['produk'] }}">{{ __('shop::shop.situs.lihat_semua') }}</a> · <a href="{{ $tautan['masuk'] }}">{{ __('shop::shop.situs.akun') }}</a></p>
@endsection
