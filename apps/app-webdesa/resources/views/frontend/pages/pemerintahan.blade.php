{{-- Fallback government page (theme contract: theme::pages.pemerintahan). Vars: $sambutan, $perangkat. --}}
@extends(theme_layout($layout ?? null, 'pemerintahan'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_pemerintahan') }}</h1>
    @if ($sambutan && $desa['kepala_desa'])
        <section data-sambutan><h2>{{ __('desa::desa.situs.sambutan', ['jabatan' => $desa['kepala_desa']['jabatan']]) }}</h2>{{ $sambutan }}</section>
    @endif
    <h2>{{ __('desa::desa.situs.perangkat_desa') }}</h2>
    @if ($perangkat)
        <div class="fb-grid" data-perangkat>
            @foreach ($perangkat as $p)
                <figure class="fb-person">@if ($p['foto'])<img src="{{ $p['foto'] }}" alt="" loading="lazy">@else<span class="fb-person-ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($p['nama'], 0, 1)) }}</span>@endif
                    <figcaption><strong>{{ $p['nama'] }}</strong><br><span class="fb-meta">{{ $p['jabatan'] }}</span></figcaption></figure>
            @endforeach
        </div>
    @else
        <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
    @endif
@endsection
