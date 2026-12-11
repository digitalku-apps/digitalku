{{-- Fallback events (theme contract: theme::pages.agenda). Vars: $mendatang, $lewat (judul, deskripsi, mulai, mulai_iso, selesai, lokasi, penyelenggara, hari, bulan). --}}
@extends(theme_layout($layout ?? null, 'agenda'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_agenda') }}</h1>
    <h2>{{ __('desa::desa.situs.agenda_mendatang') }}</h2>
    @forelse ($mendatang as $a)
        <article data-agenda class="fb-event">
            <div class="fb-date" aria-hidden="true"><b>{{ $a['hari'] }}</b><span>{{ $a['bulan'] }}</span></div>
            <div class="fb-event-body">
                <strong>{{ $a['judul'] }}</strong>
                <p class="fb-meta"><time datetime="{{ $a['mulai_iso'] }}">{{ $a['mulai'] }}</time>@if ($a['selesai']) – {{ $a['selesai'] }}@endif @if ($a['lokasi']) · {{ $a['lokasi'] }}@endif @if ($a['penyelenggara']) · {{ $a['penyelenggara'] }}@endif</p>
                @if ($a['deskripsi'])<p>{{ $a['deskripsi'] }}</p>@endif
            </div>
        </article>
    @empty
        <p class="fb-meta">{{ __('desa::desa.situs.agenda_kosong') }}</p>
    @endforelse
    @if ($lewat)
        <h2>{{ __('desa::desa.situs.agenda_lewat') }}</h2>
        @foreach ($lewat as $a)<p data-agenda-lewat>{{ $a['judul'] }} <span class="fb-meta">{{ $a['mulai'] }}</span></p>@endforeach
    @endif
@endsection
