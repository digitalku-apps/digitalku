{{-- Article card. $a: see theme README (kartu artikel). --}}
<article data-artikel="{{ $a['id'] }}">
    @if ($a['rubrik'])<a href="{{ $a['rubrik']['url'] }}" class="fb-meta">{{ $a['rubrik']['nama'] }}</a>@endif
    <h3 style="margin:.25rem 0"><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></h3>
    <p class="fb-meta">@if ($a['penulis']){{ $a['penulis']['nama'] }} · @endif<time datetime="{{ $a['waktu'] }}">{{ $a['waktu_relatif'] }}</time></p>
</article>
