{{-- Fallback guest order lookup (theme contract: theme::pages.order-check). Vars: $aksi (POST nomor, email). --}}
@extends(theme_layout($layout ?? null, 'order'))

@section('content')
    <h1>{{ __('shop::shop.pesanan.cek') }}</h1>
    @include('frontend.partials.account-status')
    <form method="post" action="{{ $aksi }}" data-cek-pesanan>
        @csrf
        <p><label>{{ __('shop::shop.pesanan.field.nomor') }}<br><input name="nomor" value="{{ old('nomor') }}" required maxlength="40"></label></p>
        <p><label>{{ __('shop::shop.akun.field.email') }}<br><input type="email" name="email" value="{{ old('email') }}" required maxlength="255"></label></p>
        <p><button type="submit">{{ __('shop::shop.pesanan.cek') }}</button></p>
    </form>
@endsection
