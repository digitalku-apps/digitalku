@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    <div class="ld-board">
        <aside class="ld-rank" data-sidebar-populer>
            @if ($populer)
                <h2 class="ld-head">{{ __('news::news.situs.populer') }}</h2>
                <ol>@foreach ($populer as $a)
                    <li><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a>@if ($portal['tampil_dibaca'] && $a['dibaca'] > 0)<span class="ld-reads">{{ number_format($a['dibaca'], 0, ',', '.') }}</span>@endif</li>
                @endforeach</ol>
            @endif
            <x-news::iklan posisi="sidebar" />
        </aside>
        <section class="ld-lead" data-home-headline>
            @if ($headline)
                @include('theme::partials.card', ['a' => $headline[0], 'gaya' => 'besar'])
                @if (count($headline) > 1)
                    <div class="ld-lead-sub">@foreach (array_slice($headline, 1, 2) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                @endif
            @endif
        </section>
        <section class="ld-tape" data-home-terbaru>
            @if ($terbaru)
                <h2 class="ld-head">{{ __('news::news.situs.terbaru') }}</h2>
                <ol>@foreach (array_slice($terbaru, 0, 9) as $a)
                    <li data-artikel="{{ $a['id'] }}" @if ($a['rubrik'] && $a['rubrik']['warna']) style="--nw-rubrik: {{ $a['rubrik']['warna'] }}" @endif>
                        <time class="ld-time" datetime="{{ $a['waktu'] }}" title="{{ $a['waktu_label'] }}">{{ $a['waktu_relatif'] }}</time>
                        <a href="{{ $a['url'] }}">{{ $a['judul'] }}</a>
                    </li>
                @endforeach</ol>
            @endif
        </section>
    </div>
    <x-news::iklan posisi="beranda_tengah" />
    @if (($pilihan ?? []) || ($topik ?? []))
        <div class="ld-strip">
            @if ($pilihan ?? [])
                <section data-home-pilihan>
                    <h2 class="ld-head">{{ __('news::news.situs.pilihan') }}</h2>
                    <div class="nw-grid">@foreach ($pilihan as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                </section>
            @endif
            @if ($topik ?? [])
                <section data-home-topik>
                    <h2 class="ld-head">{{ __('news::news.situs.topik') }}</h2>
                    <ul class="nw-chips">@foreach ($topik as $t)<li><a href="{{ $t['url'] }}">#{{ $t['judul'] }}</a></li>@endforeach</ul>
                </section>
            @endif
        </div>
    @endif
    @foreach ($blok as $b)
        <section class="nw-block ld-block" data-home-rubrik @if ($b['rubrik']['warna']) style="--nw-rubrik: {{ $b['rubrik']['warna'] }}" @endif>
            <h2 class="ld-head"><a href="{{ $b['rubrik']['url'] }}">{{ $b['rubrik']['nama'] }}</a></h2>
            <div class="ld-cols">@foreach ($b['artikel'] as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
        </section>
    @endforeach
@endsection
