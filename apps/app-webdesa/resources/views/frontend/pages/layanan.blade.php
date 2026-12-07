{{-- Fallback service page (theme contract: theme::pages.layanan). Vars: $online (bool), $jenis (nama, syarat list, perlu_ttd, url), $tautan (layanan, ajukan, status). --}}
@extends(theme_layout($layout ?? null, 'layanan'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_layanan') }}</h1>
    <p><a href="{{ $tautan['status'] }}">{{ __('desa::desa.situs.cek_status') }} →</a></p>
    @if (! $online)
        <p class="fb-meta" data-layanan-tutup>{{ __('desa::desa.situs.layanan_tutup') }}</p>
    @else
        <p>{{ __('desa::desa.situs.layanan_intro') }}</p>
        <div class="fb-grid" data-layanan-jenis>
            @forelse ($jenis as $j)
                <article style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.75rem 1rem">
                    <h2 style="font-size:1.05rem;margin:0 0 .25rem">{{ $j['nama'] }}</h2>
                    @if ($j['syarat'])<div class="fb-meta">{{ __('desa::desa.situs.syarat') }}:</div><ul style="margin:.25rem 0;padding-inline-start:1.1rem">@foreach ($j['syarat'] as $s)<li>{{ $s }}</li>@endforeach</ul>@endif
                    <a href="{{ $j['url'] }}">{{ __('desa::desa.situs.ajukan_surat') }} →</a>
                </article>
            @empty
                <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
            @endforelse
        </div>
    @endif
@endsection
