<article @class(['cl-news', 'cl-news-has-thumb' => ! empty($p['gambar'])])>
    <time class="cl-date" datetime="{{ $p['tanggal_iso'] }}">
        <span class="cl-date-day">{{ \Illuminate\Support\Carbon::parse($p['tanggal_iso'])->locale(app()->getLocale())->translatedFormat('d') }}</span>
        <span class="cl-date-month">{{ \Illuminate\Support\Carbon::parse($p['tanggal_iso'])->locale(app()->getLocale())->translatedFormat('M Y') }}</span>
    </time>
    <div class="cl-news-body">
        <h3><a href="{{ $p['url'] }}">{{ $p['judul'] }}</a></h3>
        <p>{{ $p['ringkas'] }}</p>
        <a href="{{ $p['url'] }}" class="cl-more" tabindex="-1" aria-hidden="true">{{ __('siakad::siakad.situs.read_more') }} <span class="cl-arrow">→</span></a>
    </div>
    @if (! empty($p['gambar']))
        <a href="{{ $p['url'] }}" class="cl-news-thumb" tabindex="-1" aria-hidden="true"><img src="{{ $p['gambar'] }}" alt="" loading="lazy"></a>
    @endif
</article>
