{{-- Fallback home (theme contract: theme::pages.home). Vars: $headline, $terbaru, $populer, $pilihan (list of cards), $blok (list {rubrik, artikel}), $topik, $kosong. --}}
@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <p data-home-kosong>{{ __('news::news.situs.welcome') }}</p>
    @endif
    @if ($headline)
        <section data-home-headline>
            @foreach ($headline as $a)
                <h2><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></h2>
                @if ($a['ringkasan'])<p>{{ $a['ringkasan'] }}</p>@endif
            @endforeach
        </section>
    @endif
    @if ($terbaru)
        <section data-home-terbaru><h2>{{ __('news::news.situs.terbaru') }}</h2>@foreach ($terbaru as $a)@include('frontend.partials.card', ['a' => $a])@endforeach</section>
    @endif
    <x-news::iklan posisi="beranda_tengah" />
    @foreach ($blok as $b)
        <section data-home-rubrik><h2><a href="{{ $b['rubrik']['url'] }}">{{ $b['rubrik']['nama'] }}</a></h2>@foreach ($b['artikel'] as $a)@include('frontend.partials.card', ['a' => $a])@endforeach</section>
    @endforeach
    <x-news::iklan posisi="sidebar" />
    @if ($populer)
        <section data-home-populer><h2>{{ __('news::news.situs.populer') }}</h2><ol>@foreach ($populer as $a)<li><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></li>@endforeach</ol></section>
    @endif
    @if ($pilihan)
        <section data-home-pilihan><h2>{{ __('news::news.situs.pilihan') }}</h2>@foreach ($pilihan as $a)@include('frontend.partials.card', ['a' => $a])@endforeach</section>
    @endif
    @if ($topik)
        <section data-home-topik><h2>{{ __('news::news.situs.topik') }}</h2><ul>@foreach ($topik as $t)<li><a href="{{ $t['url'] }}">{{ $t['judul'] }}</a></li>@endforeach</ul></section>
    @endif
@endsection
