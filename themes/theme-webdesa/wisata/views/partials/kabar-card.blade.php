<article class="wd-card" data-kabar="{{ $k['id'] }}">
    <a href="{{ $k['url'] }}" class="wd-card-media" tabindex="-1" aria-hidden="true">
        @if ($k['gambar'])<img src="{{ $k['gambar'] }}" alt="" loading="lazy">@else<span class="wd-card-placeholder">@include('theme::partials.icon', ['i' => 'leaf'])</span>@endif
    </a>
    <div class="wd-card-body">
        @if ($k['kategori'])<a href="{{ $k['kategori']['url'] }}" class="wd-chip">{{ $k['kategori']['nama'] }}</a>@endif
        <h3 class="wd-card-title"><a href="{{ $k['url'] }}">{{ $k['judul'] }}</a></h3>
        @if ($k['ringkasan'])<p class="wd-card-text">{{ $k['ringkasan'] }}</p>@endif
        <p class="wd-meta"><time datetime="{{ $k['waktu'] }}">{{ $k['waktu_label'] }}</time>@if ($k['penulis']) · {{ $k['penulis'] }}@endif</p>
    </div>
</article>
