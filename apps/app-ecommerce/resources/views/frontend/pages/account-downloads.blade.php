{{-- Fallback downloads (theme contract: theme::pages.account-downloads).
     Vars: $menuAkun, $unduhan: list of {nama, varian, nomor, pesanan_url|null, url|null (download link, only when available),
     status (tersedia|habis|kedaluwarsa|dicabut), status_label, sisa|null (null = unlimited), jumlah, kedaluwarsa|null}. --}}
@extends(theme_layout($layout ?? null, 'account'))

@section('content')
    <h1>{{ __('shop::shop.akun.menu.unduhan') }}</h1>
    @include('frontend.partials.account-menu')
    @if ($unduhan)
        @include('frontend.partials.download-list', ['daftar' => $unduhan, 'nomor' => true])
    @else
        <p data-unduhan-kosong>{{ __('shop::shop.unduhan.kosong') }}</p>
    @endif
@endsection
