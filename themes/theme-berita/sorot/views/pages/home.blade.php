@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    @if ($headline)
        <section class="nw-headline sr-hero" data-home-headline>
            @include('theme::partials.card', ['a' => $headline[0], 'gaya' => 'besar'])
            @if (count($headline) > 1)
                <div class="nw-headline-side sr-hero-side">@foreach (array_slice($headline, 1, 2) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
            @endif
        </section>
    @endif
    @if ($terbaru)
        <section data-home-terbaru>
            <h2 class="nw-section-title">{{ __('news::news.situs.terbaru') }}</h2>
            <div class="sr-wall">@foreach ($terbaru as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
        </section>
    @endif
    <x-news::iklan posisi="beranda_tengah" />
    @foreach ($blok as $b)
        <section class="nw-block sr-block" data-home-rubrik @if ($b['rubrik']['warna']) style="--nw-rubrik: {{ $b['rubrik']['warna'] }}" @endif>
            <h2 class="nw-section-title"><a href="{{ $b['rubrik']['url'] }}">{{ $b['rubrik']['nama'] }}</a></h2>
            <div class="sr-row">@foreach ($b['artikel'] as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
        </section>
    @endforeach
    <div class="nw-columns sr-more">
        @if ($populer)
            <section class="nw-box" data-sidebar-populer>
                <h2 class="nw-box-title">{{ __('news::news.situs.populer') }}</h2>
                <ol class="nw-rank">@foreach ($populer as $a)<li><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></li>@endforeach</ol>
            </section>
        @endif
        @if ($pilihan ?? [])
            <section class="nw-box" data-home-pilihan>
                <h2 class="nw-box-title">{{ __('news::news.situs.pilihan') }}</h2>
                @foreach ($pilihan as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach
            </section>
        @endif
        @if ($topik ?? [])
            <section class="nw-box" data-home-topik>
                <h2 class="nw-box-title">{{ __('news::news.situs.topik') }}</h2>
                <ul class="nw-chips">@foreach ($topik as $t)<li><a href="{{ $t['url'] }}">#{{ $t['judul'] }}</a></li>@endforeach</ul>
            </section>
        @endif
    </div>
@endsection
