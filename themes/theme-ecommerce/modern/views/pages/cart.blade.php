@extends(theme_layout($layout ?? null, 'cart'))

@section('content')
    <header class="tk-page-head">
        <h1>{{ __('shop::shop.keranjang.title') }}</h1>
    </header>
    @include('theme::partials.flash')

    @if ($baris === [])
        <div class="tk-empty-state" data-keranjang-kosong>
            @include('theme::partials.icon', ['i' => 'cart'])
            <p>{{ __('shop::shop.keranjang.kosong') }}</p>
            <a href="{{ $belanja }}" class="tk-btn tk-btn-primary">{{ __('shop::shop.keranjang.mulai_belanja') }}</a>
        </div>
    @else
        <form method="post" action="{{ url()->current() }}" id="form-keranjang">@csrf @method('PUT')</form>
        <div class="tk-cart">
            <ul class="tk-cart-lines" data-keranjang>
                @foreach ($baris as $b)
                    <li class="tk-cart-line" data-baris="{{ $b['variant_id'] }}">
                        <a href="{{ $b['url'] }}" class="tk-cart-thumb" tabindex="-1" aria-hidden="true">
                            @if ($b['gambar'])<img src="{{ $b['gambar'] }}" alt="" width="88" height="88" loading="lazy">@else<span class="tk-card-placeholder">@include('theme::partials.icon', ['i' => 'image'])</span>@endif
                        </a>
                        <div class="tk-cart-info">
                            <a href="{{ $b['url'] }}" class="tk-cart-name">{{ $b['nama'] }}</a>
                            @if ($b['varian'])<span class="tk-muted">{{ $b['varian'] }}</span>@endif
                            <span class="tk-muted">{{ $b['harga'] }}</span>
                            @if ($b['masalah'])<strong class="tk-cart-problem" role="alert">{{ $b['masalah'] }}</strong>@endif
                        </div>
                        <label class="tk-qty">
                            <span class="tk-sr">{{ __('shop::shop.keranjang.qty') }}</span>
                            <input form="form-keranjang" type="number" name="qty[{{ $b['variant_id'] }}]" value="{{ $b['qty'] }}" min="0" max="999" aria-label="{{ __('shop::shop.keranjang.qty') }}">
                        </label>
                        <strong class="tk-cart-sub">{{ $b['subtotal'] }}</strong>
                        <form method="post" action="{{ $b['hapus'] }}" class="tk-cart-remove">
                            @csrf @method('DELETE')
                            <button type="submit" class="tk-icon-btn" aria-label="{{ __('shop::shop.keranjang.hapus') }}: {{ $b['nama'] }}" title="{{ __('shop::shop.keranjang.hapus') }}">@include('theme::partials.icon', ['i' => 'trash'])</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <aside class="tk-summary">
                <dl>
                    <dt>{{ __('shop::shop.keranjang.subtotal') }}</dt>
                    <dd data-subtotal>{{ $subtotal }}</dd>
                </dl>
                <button form="form-keranjang" type="submit" class="tk-btn tk-btn-ghost tk-btn-block">{{ __('shop::shop.keranjang.perbarui') }}</button>
                @if ($bisaCheckout)
                    <a href="{{ $checkout }}" class="tk-btn tk-btn-primary tk-btn-block tk-btn-lg" data-checkout>{{ __('shop::shop.keranjang.checkout') }}</a>
                @endif
                <a href="{{ $belanja }}" class="tk-more">{{ __('shop::shop.keranjang.mulai_belanja') }}</a>
            </aside>
        </div>
    @endif
@endsection
