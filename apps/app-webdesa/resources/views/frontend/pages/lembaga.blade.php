{{-- Fallback institutions page (theme contract: theme::pages.lembaga). Vars: $lembaga (list nama, singkatan, url, logo). --}}
@extends(theme_layout($layout ?? null, 'lembaga'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_lembaga') }}</h1>
    @forelse ($lembaga as $l)
        <p data-lembaga><a href="{{ $l['url'] }}">{{ $l['nama'] }}</a> @if ($l['singkatan'])<span class="fb-meta">({{ $l['singkatan'] }})</span>@endif</p>
    @empty
        <p class="fb-meta">{{ __('desa::desa.situs.kosong') }}</p>
    @endforelse
@endsection
