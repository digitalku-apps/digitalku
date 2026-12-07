@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    @if ($headline)
        <section class="nw-headline" data-home-headline>
            @include('theme::partials.card', ['a' => $headline[0], 'gaya' => 'besar'])
            @if (count($headline) > 1)
                <div class="nw-headline-side">@foreach (array_slice($headline, 1) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
            @endif
        </section>
    @endif
    <div class="nw-columns">
        <div class="nw-primary">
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
                    <div class="nw-grid">@foreach ($b['artikel'] as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => $loop->first ? 'besar' : 'kecil'])@endforeach</div>
                </section>
            @endforeach
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
