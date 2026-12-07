{{-- Fallback after a complaint (theme contract: theme::pages.pengaduan-terkirim). Vars: $kode (ticket code), $status_url. --}}
@extends(theme_layout($layout ?? null, 'pengaduan-terkirim'))

@section('content')
    <h1>{{ __('desa::desa.situs.pengaduan_terkirim') }}</h1>
    <p>{{ __('desa::desa.situs.simpan_kode_tiket') }}</p>
    <p style="font-size:1.75rem;font-weight:700;letter-spacing:.1em" data-pengaduan-kode>{{ $kode }}</p>
    <p><a href="{{ $status_url }}">{{ __('desa::desa.situs.cek_pengaduan') }} →</a></p>
@endsection
