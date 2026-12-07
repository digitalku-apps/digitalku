{{-- Fallback announcements (theme contract: theme::pages.pengumuman). Vars: $pengumuman (id, judul, isi, mulai, selesai, disematkan, lampiran), $halaman. --}}
@extends(theme_layout($layout ?? null, 'pengumuman'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_pengumuman') }}</h1>
    @forelse ($pengumuman as $p)
        <article id="pengumuman-{{ $p['id'] }}" data-pengumuman style="margin-block-end:1.5rem">
            <h2 style="margin-block-end:.25rem">@if ($p['disematkan'])<span class="fb-meta">[{{ __('desa::desa.pengumuman.disematkan') }}]</span> @endif{{ $p['judul'] }}</h2>
            <p class="fb-meta">{{ $p['mulai'] }}@if ($p['selesai']) – {{ $p['selesai'] }}@endif</p>
            {{ $p['isi'] }}
            @if ($p['lampiran'])<p><a href="{{ $p['lampiran'] }}" target="_blank" rel="noopener">{{ __('desa::desa.situs.unduh_lampiran') }}</a></p>@endif
        </article>
    @empty
        <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
    @endforelse
    @include('frontend.partials.pagination')
@endsection
