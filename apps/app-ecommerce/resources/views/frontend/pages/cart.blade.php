{{-- Fallback cart (theme contract: theme::pages.cart).
     Vars: $baris: list of {variant_id, nama, varian, sku, gambar, url, harga, qty, subtotal, masalah|null, hapus (DELETE)},
     $subtotal, $bisaCheckout, $checkout, $belanja. Quantities: PUT to the cart URL with qty[variant_id]. --}}
@extends(theme_layout($layout ?? null, 'cart'))

@section('content')
    <h1>{{ __('shop::shop.keranjang.title') }}</h1>
    @include('frontend.partials.account-status')

    @if ($baris === [])
        <p data-keranjang-kosong>{{ __('shop::shop.keranjang.kosong') }}</p>
        <p><a href="{{ $belanja }}">{{ __('shop::shop.keranjang.mulai_belanja') }}</a></p>
    @else
        <form method="post" action="{{ url()->current() }}" id="form-keranjang">@csrf @method('PUT')</form>
        <table data-keranjang>
            <thead><tr><th>{{ __('shop::shop.keranjang.produk') }}</th><th>{{ __('shop::shop.keranjang.harga') }}</th><th>{{ __('shop::shop.keranjang.qty') }}</th><th>{{ __('shop::shop.keranjang.subtotal') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($baris as $b)
                    <tr data-baris="{{ $b['variant_id'] }}">
                        <td><a href="{{ $b['url'] }}">{{ $b['nama'] }}</a>@if ($b['varian']) — {{ $b['varian'] }}@endif
                            @if ($b['masalah'])<br><strong role="alert">{{ $b['masalah'] }}</strong>@endif</td>
                        <td>{{ $b['harga'] }}</td>
                        <td><input form="form-keranjang" type="number" name="qty[{{ $b['variant_id'] }}]" value="{{ $b['qty'] }}" min="0" max="999" aria-label="{{ __('shop::shop.keranjang.qty') }}"></td>
                        <td>{{ $b['subtotal'] }}</td>
                        <td><form method="post" action="{{ $b['hapus'] }}">@csrf @method('DELETE')<button type="submit">{{ __('shop::shop.keranjang.hapus') }}</button></form></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="3">{{ __('shop::shop.keranjang.subtotal') }}</th><th data-subtotal>{{ $subtotal }}</th><th></th></tr></tfoot>
        </table>
        <p><button form="form-keranjang" type="submit">{{ __('shop::shop.keranjang.perbarui') }}</button></p>
        @if ($bisaCheckout)
            <p><a href="{{ $checkout }}" data-checkout>{{ __('shop::shop.keranjang.checkout') }}</a></p>
        @endif
    @endif
@endsection
