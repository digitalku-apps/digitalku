<article class="pt-row">
    <time class="pt-row-date" datetime="{{ $p['tanggal_iso'] }}">
        <strong>{{ substr($p['tanggal_iso'], 8, 2) }}</strong>
        <span>{{ substr($p['tanggal_iso'], 0, 7) }}</span>
    </time>
    <div class="pt-row-body">
        <h3><a href="{{ $p['url'] }}" class="pt-stretched">{{ $p['judul'] }}</a></h3>
        <p>{{ $p['ringkas'] }}</p>
    </div>
    <span class="pt-arrow pt-row-go" aria-hidden="true">→</span>
</article>
