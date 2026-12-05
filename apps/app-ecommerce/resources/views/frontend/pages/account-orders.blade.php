{{-- Fallback order history (theme contract: theme::pages.account-orders). Vars: $menuAkun, $pesanan: list of {nomor, tanggal, status, status_label, total, url}, $paginator. --}}
@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <h1>{{ __('shop::shop.akun.menu.pesanan') }}</h1>
    @include('frontend.partials.account-menu')
    @forelse ($pesanan as $p)
        <p data-akun-pesanan><a href="{{ $p['url'] }}">{{ $p['nomor'] }}</a> · {{ $p['tanggal'] }} · {{ $p['status_label'] }} · {{ $p['total'] }}</p>
    @empty
        <p>{{ __('shop::shop.akun.pesanan_kosong') }}</p>
    @endforelse
    {{ $paginator->links() }}
@endsection
