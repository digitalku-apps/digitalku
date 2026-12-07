{{-- Fallback status check (theme contract: theme::pages.surat-status). Vars: $kode, $surat (kode, jenis, status, status_label, diajukan, selesai, alasan_tolak, bisa_unduh) or null,
     $aksi_cek (GET field kode), $aksi_unduh (POST fields kode, tanggal_lahir; errors in bag "unduh"). No personal data. --}}
@extends(theme_layout($layout ?? null, 'surat-status'))

@section('content')
    <h1>{{ __('desa::desa.situs.cek_status') }}</h1>
    <form method="get" action="{{ $aksi_cek }}" data-form-status style="display:flex;gap:.5rem;flex-wrap:wrap">
        <input type="text" name="kode" value="{{ $kode }}" maxlength="12" placeholder="{{ __('desa::desa.situs.kode_pelacakan') }}" required>
        <button type="submit">{{ __('desa::desa.situs.cek') }}</button>
    </form>
    @if ($kode !== '' && ! $surat)
        <p class="fb-meta" data-status-kosong>{{ __('desa::desa.situs.kode_tidak_ditemukan') }}</p>
    @elseif ($surat)
        <dl data-status-surat="{{ $surat['status'] }}" style="display:grid;grid-template-columns:auto 1fr;gap:.25rem 1rem">
            <dt class="fb-meta">{{ __('desa::desa.situs.jenis_surat') }}</dt><dd style="margin:0">{{ $surat['jenis'] }}</dd>
            <dt class="fb-meta">{{ __('desa::desa.situs.status') }}</dt><dd style="margin:0;font-weight:700">{{ $surat['status_label'] }}</dd>
            <dt class="fb-meta">{{ __('desa::desa.situs.diajukan') }}</dt><dd style="margin:0">{{ $surat['diajukan'] }}</dd>
            @if ($surat['selesai'])<dt class="fb-meta">{{ __('desa::desa.situs.selesai') }}</dt><dd style="margin:0">{{ $surat['selesai'] }}</dd>@endif
            @if ($surat['alasan_tolak'])<dt class="fb-meta">{{ __('desa::desa.situs.alasan') }}</dt><dd style="margin:0">{{ $surat['alasan_tolak'] }}</dd>@endif
        </dl>
        @if ($surat['bisa_unduh'])
            <h2>{{ __('desa::desa.situs.unduh_surat') }}</h2>
            <form method="post" action="{{ $aksi_unduh }}" data-form-unduh style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:end">
                @csrf
                <input type="hidden" name="kode" value="{{ $surat['kode'] }}">
                <label>{{ __('desa::desa.situs.tanggal_lahir') }}<input type="date" name="tanggal_lahir" required style="display:block"></label>
                <button type="submit">{{ __('desa::desa.situs.unduh') }}</button>
            </form>
            @if ($errors->unduh->any())<p style="color:#b91c1c" data-form-error>{{ $errors->unduh->first() }}</p>@endif
        @endif
    @endif
@endsection
