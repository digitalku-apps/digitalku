@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    @if ($headline)
        <section class="ar-score" data-home-headline>
            <div class="ar-score-lead">@include('theme::partials.card', ['a' => $headline[0], 'gaya' => 'besar'])</div>
            @if (count($headline) > 1)
                <ol class="ar-score-list">
                    @foreach (array_slice($headline, 1, 4) as $a)
                        <li data-artikel="{{ $a['id'] }}" @if ($a['rubrik'] && $a['rubrik']['warna']) style="--nw-rubrik: {{ $a['rubrik']['warna'] }}" @endif>
                            <span class="ar-rank" aria-hidden="true">{{ $loop->iteration + 1 }}</span>
                            <div>
                                @if ($a['rubrik'])<a href="{{ $a['rubrik']['url'] }}" class="nw-label">{{ $a['rubrik']['nama'] }}</a>@endif
                                <h3 class="nw-card-title"><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></h3>
                                <p class="nw-meta"><time datetime="{{ $a['waktu'] }}" title="{{ $a['waktu_label'] }}">{{ $a['waktu_relatif'] }}</time></p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endif
    <div class="nw-columns">
        <div class="nw-primary">
            @if ($terbaru)
                <section data-home-terbaru>
                    <h2 class="ar-ribbon"><span>{{ __('news::news.situs.terbaru') }}</span></h2>
                    <div class="ar-grid">@foreach (array_slice($terbaru, 0, 6) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                </section>
            @endif
            <x-news::iklan posisi="beranda_tengah" />
            @foreach ($blok as $b)
                <section class="nw-block" data-home-rubrik @if ($b['rubrik']['warna']) style="--nw-rubrik: {{ $b['rubrik']['warna'] }}" @endif>
                    <h2 class="ar-ribbon"><a href="{{ $b['rubrik']['url'] }}"><span>{{ $b['rubrik']['nama'] }}</span></a></h2>
                    <div class="ar-grid">@foreach (array_slice($b['artikel'], 0, 3) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                </section>
            @endforeach
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
