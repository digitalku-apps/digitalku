@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    @if ($headline)
        <section class="nw-hero" data-home-headline>
            @foreach (array_slice($headline, 0, 3) as $a)
                @include('theme::partials.card', ['a' => $a, 'gaya' => $loop->first ? 'besar' : 'sedang'])
            @endforeach
        </section>
    @endif
    @if ($terbaru)
        <section data-home-terbaru>
            <h2 class="nw-section-title">{{ __('news::news.situs.terbaru') }}</h2>
            <div class="nw-grid nw-grid-3">@foreach ($terbaru as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
        </section>
    @endif
    <x-news::iklan posisi="beranda_tengah" />
    <div class="nw-columns">
        <div class="nw-primary">
            @foreach ($blok as $b)
                <section class="nw-block" data-home-rubrik @if ($b['rubrik']['warna']) style="--nw-rubrik: {{ $b['rubrik']['warna'] }}" @endif>
                    <h2 class="nw-section-title"><a href="{{ $b['rubrik']['url'] }}">{{ $b['rubrik']['nama'] }}</a></h2>
                    <div class="nw-grid">@foreach ($b['artikel'] as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => $loop->first ? 'besar' : 'kecil'])@endforeach</div>
                </section>
            @endforeach
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
