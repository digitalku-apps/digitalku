{{-- Fallback complaints page (theme contract: theme::pages.pengaduan). Vars: $aktif (form open), $daftar (list of judul, isi, kategori, status, status_label,
     tanggal, nama (masked), tanggapan, ditanggapi) or null when the public list is off, $halaman (pager) or null, $tautan (pengaduan, buat, status). Texts are plain. --}}
@extends(theme_layout($layout ?? null, 'pengaduan'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_pengaduan') }}</h1>
    @if ($aktif)
        <p>{{ __('desa::desa.situs.pengaduan_intro') }}</p>
        <p><a href="{{ $tautan['buat'] }}" data-pengaduan-buat>{{ __('desa::desa.situs.buat_pengaduan') }} →</a></p>
    @else
        <p class="fb-meta" data-pengaduan-tutup>{{ __('desa::desa.situs.pengaduan_tutup') }}</p>
    @endif
    <p><a href="{{ $tautan['status'] }}">{{ __('desa::desa.situs.cek_pengaduan') }} →</a></p>

    @if ($daftar !== null)
        <h2>{{ __('desa::desa.situs.pengaduan_publik') }}</h2>
        <div data-pengaduan-daftar>
            @forelse ($daftar as $p)
                <article style="border-block-end:1px solid #e5e7eb;padding-block:.75rem">
                    <h3 style="margin:0 0 .25rem">{{ $p['judul'] }}</h3>
                    <div class="fb-meta">{{ $p['nama'] }} · {{ $p['tanggal'] }} · {{ $p['kategori'] }} · <strong>{{ $p['status_label'] }}</strong></div>
                    <p style="white-space:pre-line">{{ $p['isi'] }}</p>
                    @if ($p['tanggapan'])
                        <blockquote style="margin:0;padding:.5rem .75rem;border-inline-start:3px solid #16a34a;background:#f0fdf4">
                            <div class="fb-meta">{{ __('desa::desa.situs.tanggapan_petugas') }}@if ($p['ditanggapi']) · {{ $p['ditanggapi'] }}@endif</div>
                            <p style="white-space:pre-line;margin:.25rem 0 0">{{ $p['tanggapan'] }}</p>
                        </blockquote>
                    @endif
                </article>
            @empty
                <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
            @endforelse
        </div>
        @include('frontend.partials.pagination')
    @endif
@endsection
