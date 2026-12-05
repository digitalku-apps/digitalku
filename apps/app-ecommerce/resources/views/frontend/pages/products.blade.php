{{-- Fallback catalog (theme contract: theme::pages.products). Vars: $q, $produk: list of {id, nama, ringkasan, url, gambar, harga, tersedia}, $paginator. --}}
@extends(theme_layout($layout ?? null, 'products'))

@section('content')
    <h1>{{ __('shop::shop.situs.produk') }}</h1>
    <form method="get" role="search"><input type="search" name="q" value="{{ $q }}" placeholder="{{ __('shop::shop.situs.cari') }}"> <button type="submit">{{ __('shop::shop.situs.cari') }}</button></form>
    @forelse ($produk as $p)
        <article data-produk="{{ $p['id'] }}">
            @if ($p['gambar'])<img src="{{ $p['gambar'] }}" alt="" width="160" loading="lazy">@endif
            <h2><a href="{{ $p['url'] }}">{{ $p['nama'] }}</a></h2>
            <p>{{ $p['harga'] }} @unless ($p['tersedia'])<small>({{ __('shop::shop.situs.habis') }})</small>@endunless</p>
        </article>
    @empty
        <p>{{ __('shop::shop.situs.produk_kosong') }}</p>
    @endforelse
    {{ $paginator->links() }}
@endsection
