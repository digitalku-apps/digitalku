<article class="modern-card">
    <time datetime="{{ $p['tanggal_iso'] }}">{{ $p['tanggal'] }}</time>
    <h3><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h3>
    <p>{{ $p['ringkas'] }}</p>
    <a href="{{ $p['url'] }}" class="modern-more">{{ __('siakad::siakad.situs.read_more') }} →</a>
</article>
