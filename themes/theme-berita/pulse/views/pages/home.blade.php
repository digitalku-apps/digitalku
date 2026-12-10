@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    <div class="nw-columns">
        <div class="nw-primary">
            @if ($headline)
                <section class="nw-headline" data-home-headline>
                    @include('theme::partials.card', ['a' => $headline[0], 'gaya' => 'besar'])
                    @if (count($headline) > 1)
                        <div class="nw-headline-side">@foreach (array_slice($headline, 1) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                    @endif
                </section>
            @endif
            @if ($terbaru)
                <section data-home-terbaru>
                    <h2 class="nw-section-title pu-live"><span class="pu-dot" aria-hidden="true"></span>{{ __('news::news.situs.terbaru') }}</h2>
                    <ol class="pu-feed">
                        @foreach ($terbaru as $a)
                            <li class="pu-item" data-artikel="{{ $a['id'] }}" @if ($a['rubrik'] && $a['rubrik']['warna']) style="--nw-rubrik: {{ $a['rubrik']['warna'] }}" @endif>
                                <time class="pu-time" datetime="{{ $a['waktu'] }}" title="{{ $a['waktu_label'] }}">{{ $a['waktu_relatif'] }}</time>
                                <div class="pu-item-body">
                                    @if ($a['rubrik'])<a href="{{ $a['rubrik']['url'] }}" class="nw-label">{{ $a['rubrik']['nama'] }}</a>@endif
                                    <h3 class="nw-card-title"><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></h3>
                                    @if ($a['ringkasan'])<p class="pu-sum">{{ $a['ringkasan'] }}</p>@endif
                                    @if ($a['penulis'])<p class="nw-meta">{{ $a['penulis']['nama'] }}@if ($portal['tampil_dibaca'] && $a['dibaca'] > 0) · @include('theme::partials.icon', ['i' => 'eye']){{ number_format($a['dibaca'], 0, ',', '.') }}@endif</p>@endif
                                </div>
                                @if ($a['gambar'])<a href="{{ $a['url'] }}" class="pu-thumb" tabindex="-1" aria-hidden="true"><img src="{{ $a['gambar'] }}" alt="" loading="lazy"></a>@endif
                            </li>
                        @endforeach
                    </ol>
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
