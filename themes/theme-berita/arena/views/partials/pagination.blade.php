@if ($halaman['dari'] > 1)
    <nav class="nw-pager" aria-label="{{ __('news::news.situs.halaman') }}">
        @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev" class="nw-btn">{{ __('news::news.situs.sebelumnya') }}</a>@endif
        <span>{{ __('news::news.situs.halaman_dari', ['ke' => $halaman['ke'], 'dari' => $halaman['dari']]) }}</span>
        @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next" class="nw-btn">{{ __('news::news.situs.berikutnya') }}</a>@endif
    </nav>
@endif
