{{-- Fallback article page (theme contract: theme::pages.article).
     Vars: $artikel (card + isi, gambar_kredit, galeri, video, dateline, sumber, diperbarui_label, tag, topik, profil), $terkait, $populer, $bagikan, $pratinjau. --}}
@extends(theme_layout($layout ?? null, 'article'))

@section('content')
    @if ($pratinjau)<p role="status" data-pratinjau>{{ __('news::news.situs.pratinjau') }}</p>@endif
    <article data-artikel-detail="{{ $artikel['id'] }}">
        @if ($artikel['rubrik'])<a href="{{ $artikel['rubrik']['url'] }}" class="fb-meta">{{ $artikel['rubrik']['nama'] }}</a>@endif
        <h1>{{ $artikel['judul'] }}</h1>
        <p class="fb-meta">
            @if ($artikel['penulis'])@if ($artikel['penulis']['url'])<a href="{{ $artikel['penulis']['url'] }}" rel="author">{{ $artikel['penulis']['nama'] }}</a>@else{{ $artikel['penulis']['nama'] }}@endif · @endif
            <time datetime="{{ $artikel['waktu'] }}">{{ $artikel['waktu_label'] }}</time>
            @if ($artikel['diperbarui_label']) · {{ __('news::news.situs.diperbarui', ['waktu' => $artikel['diperbarui_label']]) }}@endif
            @if ($portal['tampil_dibaca']) · {{ __('news::news.situs.dibaca', ['n' => number_format($artikel['dibaca'], 0, ',', '.')]) }}@endif
        </p>
        @if ($artikel['video'])
            <iframe src="{{ $artikel['video'] }}" width="720" height="405" allowfullscreen loading="lazy" title="{{ $artikel['judul'] }}" data-artikel-video></iframe>
        @elseif ($artikel['gambar'])
            <figure><img src="{{ $artikel['gambar'] }}" alt="{{ $artikel['gambar_keterangan'] ?? $artikel['judul'] }}" width="1200" height="675">
                @if ($artikel['gambar_keterangan'] || $artikel['gambar_kredit'])<figcaption class="fb-meta">{{ $artikel['gambar_keterangan'] }} @if ($artikel['gambar_kredit'])({{ $artikel['gambar_kredit'] }})@endif</figcaption>@endif</figure>
        @endif
        @foreach ($artikel['galeri'] as $g)
            <figure data-artikel-galeri><img src="{{ $g['url'] }}" alt="{{ $g['keterangan'] ?? '' }}" loading="lazy">@if ($g['keterangan'] ?? null)<figcaption class="fb-meta">{{ $g['keterangan'] }}</figcaption>@endif</figure>
        @endforeach
        <div data-artikel-isi>{{ $artikel['isi'] }}</div>
        @if ($artikel['sumber'])<p class="fb-meta">{{ __('news::news.situs.sumber') }}: @if ($artikel['sumber']['url'])<a href="{{ $artikel['sumber']['url'] }}" rel="nofollow noopener" target="_blank">{{ $artikel['sumber']['nama'] }}</a>@else{{ $artikel['sumber']['nama'] }}@endif</p>@endif
        @if ($artikel['tag'])<p data-artikel-tag>@foreach ($artikel['tag'] as $t)<a href="{{ $t['url'] }}">#{{ $t['nama'] }}</a> @endforeach</p>@endif
        <p data-bagikan>{{ __('news::news.situs.bagikan') }}: @foreach ($bagikan as $k => $u)<a href="{{ $u }}" target="_blank" rel="noopener">{{ __('news::news.situs.bagikan_ke.'.$k) }}</a> @endforeach</p>
        @if ($artikel['profil'])<aside data-artikel-penulis><strong>{{ $artikel['profil']['nama'] }}</strong>@if ($artikel['profil']['bio'])<p>{{ $artikel['profil']['bio'] }}</p>@endif</aside>@endif
    </article>
    @if ($terkait)<section data-terkait><h2>{{ __('news::news.situs.terkait') }}</h2>@foreach ($terkait as $a)@include('frontend.partials.card', ['a' => $a])@endforeach</section>@endif
@endsection
