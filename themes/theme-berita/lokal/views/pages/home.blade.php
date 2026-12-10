@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    <div class="nw-columns">
        <div class="nw-primary">
            @if ($headline)
                <section class="lk-hero" data-home-headline>
                    <div class="lk-hero-main">@include('theme::partials.card', ['a' => $headline[0], 'gaya' => 'besar'])</div>
                    @if (count($headline) > 1)
                        <div class="lk-hero-side">@foreach (array_slice($headline, 1, 3) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                    @endif
                </section>
            @endif
            @if ($terbaru)
                <section class="lk-panel" data-home-terbaru>
                    <h2 class="lk-title">{{ __('news::news.situs.terbaru') }}</h2>
                    <div class="lk-grid">@foreach (array_slice($terbaru, 0, 6) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                </section>
            @endif
            <x-news::iklan posisi="beranda_tengah" />
            @foreach ($blok as $b)
                <section class="nw-block lk-panel lk-tint" data-home-rubrik @if ($b['rubrik']['warna']) style="--nw-rubrik: {{ $b['rubrik']['warna'] }}" @endif>
                    <h2 class="lk-title"><a href="{{ $b['rubrik']['url'] }}">{{ $b['rubrik']['nama'] }}</a></h2>
                    <div class="lk-grid">@foreach ($b['artikel'] as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                </section>
            @endforeach
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
