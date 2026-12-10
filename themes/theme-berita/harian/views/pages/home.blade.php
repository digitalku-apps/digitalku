@extends(theme_layout($layout ?? null, 'home'))

@section('content')
    @if ($kosong)
        <div class="nw-empty" data-home-kosong><h1>{{ $portal['nama'] }}</h1><p>{{ __('news::news.situs.welcome') }}</p></div>
    @endif
    <div class="hr-front">
        @if ($terbaru)
            <section class="hr-col hr-left" data-home-terbaru>
                <h2 class="nw-section-title">{{ __('news::news.situs.terbaru') }}</h2>
                <div class="nw-list">@foreach ($terbaru as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => $loop->index < 2 ? 'kecil' : 'daftar'])@endforeach</div>
            </section>
        @endif
        @if ($headline)
            <section class="hr-col hr-center" data-home-headline>
                @include('theme::partials.card', ['a' => $headline[0], 'gaya' => 'besar'])
                @if (count($headline) > 1)
                    <div class="hr-pair">@foreach (array_slice($headline, 1, 2) as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                @endif
            </section>
        @endif
        <aside class="hr-col hr-right">
            @if ($populer)
                <section data-sidebar-populer>
                    <h2 class="nw-section-title">{{ __('news::news.situs.populer') }}</h2>
                    <ol class="nw-rank">@foreach ($populer as $a)<li><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></li>@endforeach</ol>
                </section>
            @endif
            @if ($pilihan ?? [])
                <section data-home-pilihan>
                    <h2 class="nw-section-title">{{ __('news::news.situs.pilihan') }}</h2>
                    @foreach ($pilihan as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'daftar'])@endforeach
                </section>
            @endif
            @if ($topik ?? [])
                <section data-home-topik>
                    <h2 class="nw-section-title">{{ __('news::news.situs.topik') }}</h2>
                    <ul class="nw-chips">@foreach ($topik as $t)<li><a href="{{ $t['url'] }}">#{{ $t['judul'] }}</a></li>@endforeach</ul>
                </section>
            @endif
            <x-news::iklan posisi="sidebar" />
        </aside>
    </div>
    <x-news::iklan posisi="beranda_tengah" />
    @if ($blok)
        <div class="hr-blocks">
            @foreach ($blok as $b)
                <section class="hr-block" data-home-rubrik @if ($b['rubrik']['warna']) style="--nw-rubrik: {{ $b['rubrik']['warna'] }}" @endif>
                    <h2 class="nw-section-title"><a href="{{ $b['rubrik']['url'] }}">{{ $b['rubrik']['nama'] }}</a></h2>
                    @foreach ($b['artikel'] as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => $loop->first ? 'kecil' : 'daftar'])@endforeach
                </section>
            @endforeach
        </div>
    @endif
@endsection
