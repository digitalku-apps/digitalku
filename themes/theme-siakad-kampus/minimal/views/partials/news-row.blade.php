<article class="minimal-row">
    <time datetime="{{ $p['tanggal_iso'] }}">{{ $p['tanggal'] }}</time>
    <div>
        <h3><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h3>
        <p>{{ $p['ringkas'] }}</p>
    </div>
</article>
