@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    @if (theme_option('show_tanggal', true))<p class="nw-date">{{ $portal['tanggal'] }}</p>@endif
    @if ($headline)
        <section class="nw-lead-story" data-home-headline>
            @foreach (array_slice($headline, 0, 1) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'besar'])@endforeach
            @if (count($headline) > 1)
                <div class="nw-list">@foreach (array_slice($headline, 1) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'daftar'])@endforeach</div>
            @endif
        </section>
    @endif
    @if ($terbaru)
        <section data-home-terbaru>
            <h2 class="nw-section-title">{{ __('news::news.situs.terbaru') }}</h2>
            <div class="nw-list">@foreach ($terbaru as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'sedang'])@endforeach</div>
        </section>
    @endif
    <x-news::iklan posisi="beranda_tengah" />
    @foreach ($blok as $b)
        <section class="nw-block" data-home-rubrik @if ($b['rubrik']['warna']) style="--nw-rubrik: {{ $b['rubrik']['warna'] }}" @endif>
            <h2 class="nw-section-title"><a href="{{ $b['rubrik']['url'] }}">{{ $b['rubrik']['nama'] }}</a></h2>
            <div class="nw-list">@foreach ($b['artikel'] as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'daftar'])@endforeach</div>
        </section>
    @endforeach
    @include('theme::partials.sidebar')
@endsection
