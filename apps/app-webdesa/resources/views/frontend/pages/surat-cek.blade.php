{{-- Fallback authenticity check, the QR target (theme contract: theme::pages.surat-cek). Vars: $surat (jenis, nomor, tanggal, nama (masked), penandatangan) or null. --}}
@extends(theme_layout($layout ?? null, 'surat-cek'))

@section('content')
    <h1>{{ __('desa::desa.situs.cek_keaslian') }}</h1>
    @if ($surat)
        <p style="color:#15803d;font-weight:700" data-surat-asli>{{ __('desa::desa.situs.surat_asli') }}</p>
        <dl style="display:grid;grid-template-columns:auto 1fr;gap:.25rem 1rem">
            <dt class="fb-meta">{{ __('desa::desa.situs.jenis_surat') }}</dt><dd style="margin:0">{{ $surat['jenis'] }}</dd>
            <dt class="fb-meta">{{ __('desa::desa.situs.nomor_surat') }}</dt><dd style="margin:0">{{ $surat['nomor'] }}</dd>
            <dt class="fb-meta">{{ __('desa::desa.situs.tanggal_surat') }}</dt><dd style="margin:0">{{ $surat['tanggal'] }}</dd>
            <dt class="fb-meta">{{ __('desa::desa.situs.atas_nama') }}</dt><dd style="margin:0">{{ $surat['nama'] }}</dd>
            @if ($surat['penandatangan'])<dt class="fb-meta">{{ __('desa::desa.situs.ditandatangani') }}</dt><dd style="margin:0">{{ $surat['penandatangan'] }}</dd>@endif
        </dl>
    @else
        <p style="color:#b91c1c;font-weight:700" data-surat-palsu>{{ __('desa::desa.situs.surat_tidak_ditemukan') }}</p>
    @endif
@endsection
