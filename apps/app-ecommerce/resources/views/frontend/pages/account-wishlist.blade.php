{{-- Fallback wishlist (theme contract: theme::pages.account-wishlist).
     Vars: $menuAkun, $produk: list of product cards + hapus (POST URL that removes it), $belanja. --}}
@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <h1>{{ __('shop::shop.akun.menu.wishlist') }}</h1>
    @include('frontend.partials.account-menu')
    @include('frontend.partials.account-status')
    @forelse ($produk as $p)
        <article data-wishlist="{{ $p['id'] }}">
            <h2><a href="{{ $p['url'] }}">{{ $p['nama'] }}</a></h2>
            <p>{{ $p['harga'] }} @unless ($p['tersedia'])<small>({{ __('shop::shop.situs.habis') }})</small>@endunless</p>
            <form method="post" action="{{ $p['hapus'] }}">@csrf <button type="submit">{{ __('shop::shop.wishlist.hapus') }}</button></form>
        </article>
    @empty
        <p data-wishlist-kosong>{{ __('shop::shop.wishlist.kosong') }}</p>
        <p><a href="{{ $belanja }}">{{ __('shop::shop.keranjang.mulai_belanja') }}</a></p>
    @endforelse
@endsection
