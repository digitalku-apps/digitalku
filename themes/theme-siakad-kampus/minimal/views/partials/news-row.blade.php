<article class="ed-row @if ($p['gambar']) has-thumb @endif">
    <time class="ed-row-date" datetime="{{ $p['tanggal_iso'] }}">{{ $p['tanggal'] }}</time>
    <div class="ed-row-body">
        <h3 class="ed-row-title"><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h3>
        @if ($p['ringkas'])<p class="ed-row-excerpt">{{ $p['ringkas'] }}</p>@endif
    </div>
    @if ($p['gambar'])<a href="{{ $p['url'] }}" class="ed-row-thumb" tabindex="-1" aria-hidden="true"><img src="{{ $p['gambar'] }}" alt="" loading="lazy"></a>@endif
</article>
