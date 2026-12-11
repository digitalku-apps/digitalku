<aside class="nw-sidebar">
    <x-news::iklan posisi="sidebar" />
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
    @if (($topik ?? []) && array_is_list($topik))
        <section class="nw-box" data-home-topik>
            <h2 class="nw-box-title">{{ __('news::news.situs.topik') }}</h2>
            <ul class="nw-chips">@foreach ($topik as $t)<li><a href="{{ $t['url'] }}">#{{ $t['judul'] }}</a></li>@endforeach</ul>
        </section>
    @endif
</aside>
