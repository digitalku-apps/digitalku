{{-- Fallback complaint status (theme contract: theme::pages.pengaduan-status). Vars: $kode, $pengaduan (kode, judul, isi, kategori, status, status_label,
     tanggal, tanggapan, ditanggapi) or null, $aksi_cek (GET field kode). No contact details. --}}
@extends(theme_layout($layout ?? null, 'pengaduan-status'))

@section('content')
    <h1>{{ __('desa::desa.situs.cek_pengaduan') }}</h1>
    <form method="get" action="{{ $aksi_cek }}" data-form-status style="display:flex;gap:.5rem;flex-wrap:wrap">
        <input type="text" name="kode" value="{{ $kode }}" maxlength="12" placeholder="{{ __('desa::desa.situs.kode_tiket') }}" required>
        <button type="submit">{{ __('desa::desa.situs.cek') }}</button>
    </form>
    @if ($kode !== '' && ! $pengaduan)
        <p class="fb-meta" data-status-kosong>{{ __('desa::desa.situs.kode_tidak_ditemukan') }}</p>
    @elseif ($pengaduan)
        <article data-status-pengaduan="{{ $pengaduan['status'] }}">
            <h2>{{ $pengaduan['judul'] }}</h2>
            <div class="fb-meta">{{ $pengaduan['tanggal'] }} · {{ $pengaduan['kategori'] }} · <strong>{{ $pengaduan['status_label'] }}</strong></div>
            <p style="white-space:pre-line">{{ $pengaduan['isi'] }}</p>
            <h3>{{ __('desa::desa.situs.tanggapan_petugas') }}</h3>
            @if ($pengaduan['tanggapan'])
                <p style="white-space:pre-line" data-pengaduan-tanggapan>{{ $pengaduan['tanggapan'] }}</p>
                @if ($pengaduan['ditanggapi'])<p class="fb-meta">{{ $pengaduan['ditanggapi'] }}</p>@endif
            @else
                <p class="fb-meta">{{ __('desa::desa.situs.belum_ditanggapi') }}</p>
            @endif
        </article>
    @endif
@endsection
