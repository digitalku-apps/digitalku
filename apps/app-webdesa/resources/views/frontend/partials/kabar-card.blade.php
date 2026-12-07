{{-- News card. $k: card data (see theme README). --}}
<article data-kabar="{{ $k['id'] }}" style="margin-block-end:1.25rem">
    @if ($k['kategori'])<a href="{{ $k['kategori']['url'] }}" class="fb-meta">{{ $k['kategori']['nama'] }}</a>@endif
    <h3 style="margin:.25rem 0"><a href="{{ $k['url'] }}">{{ $k['judul'] }}</a></h3>
    <div class="fb-meta"><time datetime="{{ $k['waktu'] }}">{{ $k['waktu_label'] }}</time>@if ($k['penulis']) · {{ $k['penulis'] }}@endif</div>
    @if ($k['ringkasan'])<p style="margin:.25rem 0">{{ $k['ringkasan'] }}</p>@endif
</article>
