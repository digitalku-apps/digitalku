@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <header class="tk-page-head">
        <h1>{{ __('shop::shop.akun.menu.wishlist') }}</h1>
    </header>
    @include('frontend.partials.account-menu')
    @include('theme::partials.flash')

    @if ($produk)
        <div class="tk-grid">
            @foreach ($produk as $p)
                <div class="tk-wish-item" data-wishlist="{{ $p['id'] }}">
                    @include('theme::partials.product-card', ['p' => $p])
                    <form method="post" action="{{ $p['hapus'] }}" class="tk-wish-remove">
                        @csrf
                        <button type="submit" class="tk-icon-btn" aria-label="{{ __('shop::shop.wishlist.hapus') }}: {{ $p['nama'] }}" title="{{ __('shop::shop.wishlist.hapus') }}">@include('theme::partials.icon', ['i' => 'trash'])</button>
                    </form>
                </div>
            @endforeach
        </div>
    @else
        <div class="tk-empty-state" data-wishlist-kosong>
            @include('theme::partials.icon', ['i' => 'heart'])
            <p>{{ __('shop::shop.wishlist.kosong') }}</p>
            <a href="{{ $belanja }}" class="tk-btn tk-btn-primary">{{ __('shop::shop.keranjang.mulai_belanja') }}</a>
        </div>
    @endif
@endsection
