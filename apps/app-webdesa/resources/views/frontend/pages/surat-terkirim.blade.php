{{-- Fallback after a request (theme contract: theme::pages.surat-terkirim). Vars: $kode (tracking code), $status_url. --}}
@extends(theme_layout($layout ?? null, 'surat-terkirim'))

@section('content')
    <h1>{{ __('desa::desa.situs.pengajuan_terkirim') }}</h1>
    <p>{{ __('desa::desa.situs.simpan_kode') }}</p>
    <p style="font-size:1.75rem;font-weight:700;letter-spacing:.1em" data-surat-kode>{{ $kode }}</p>
    <p><a href="{{ $status_url }}">{{ __('desa::desa.situs.cek_status') }} →</a></p>
@endsection
