<article class="wd-card" data-kabar="{{ $k['id'] }}">
    <p class="wd-meta"><time datetime="{{ $k['waktu'] }}">{{ $k['waktu_label'] }}</time>@if ($k['kategori']) · <a href="{{ $k['kategori']['url'] }}">{{ $k['kategori']['nama'] }}</a>@endif</p>
    <h3 class="wd-card-title"><a href="{{ $k['url'] }}">{{ $k['judul'] }}</a></h3>
    @if ($k['ringkasan'])<p class="wd-card-text">{{ $k['ringkasan'] }}</p>@endif
</article>
