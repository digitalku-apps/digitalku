@extends(theme_layout($layout ?? null, 'article'))

@section('content')
    @if ($pratinjau)<p role="status" class="nw-notice" data-pratinjau>{{ __('news::news.situs.pratinjau') }}</p>@endif
    <div class="nw-columns">
        <div class="nw-primary">
            <article class="nw-article" data-artikel-detail="{{ $artikel['id'] }}" @if ($artikel['rubrik'] && $artikel['rubrik']['warna']) style="--nw-rubrik: {{ $artikel['rubrik']['warna'] }}" @endif>
                <header>
                    @if ($artikel['rubrik'])<a href="{{ $artikel['rubrik']['url'] }}" class="nw-label">{{ $artikel['rubrik']['nama'] }}</a>@endif
                    <h1 class="nw-article-title">{{ $artikel['judul'] }}</h1>
                    @if ($artikel['ringkasan'])<p class="nw-lead">{{ $artikel['ringkasan'] }}</p>@endif
                    <p class="nw-meta">
                        @if ($artikel['penulis'])@if ($artikel['penulis']['url'])<a href="{{ $artikel['penulis']['url'] }}" rel="author">{{ $artikel['penulis']['nama'] }}</a>@else{{ $artikel['penulis']['nama'] }}@endif · @endif
                        <time datetime="{{ $artikel['waktu'] }}">{{ $artikel['waktu_label'] }}</time>
                        @if ($artikel['diperbarui_label']) · {{ __('news::news.situs.diperbarui', ['waktu' => $artikel['diperbarui_label']]) }}@endif
                        @if ($portal['tampil_dibaca']) · @include('theme::partials.icon', ['i' => 'eye']){{ __('news::news.situs.dibaca', ['n' => number_format($artikel['dibaca'], 0, ',', '.')]) }}@endif
                    </p>
                </header>
                @if ($artikel['video'])
                    <div class="nw-video"><iframe src="{{ $artikel['video'] }}" allowfullscreen loading="lazy" title="{{ $artikel['judul'] }}" data-artikel-video></iframe></div>
                @elseif ($artikel['gambar'])
                    <figure class="nw-figure"><img src="{{ $artikel['gambar'] }}" alt="{{ $artikel['gambar_keterangan'] ?? $artikel['judul'] }}" width="1200" height="675">
                        @if ($artikel['gambar_keterangan'] || $artikel['gambar_kredit'])<figcaption>{{ $artikel['gambar_keterangan'] }} @if ($artikel['gambar_kredit'])<span>({{ $artikel['gambar_kredit'] }})</span>@endif</figcaption>@endif</figure>
                @endif
                @if ($artikel['galeri'])
                    <div class="nw-gallery">@foreach ($artikel['galeri'] as $g)<figure data-artikel-galeri><img src="{{ $g['url'] }}" alt="{{ $g['keterangan'] ?? '' }}" loading="lazy">@if ($g['keterangan'] ?? null)<figcaption>{{ $g['keterangan'] }}</figcaption>@endif</figure>@endforeach</div>
                @endif
                <div class="nw-prose" data-artikel-isi>{{ $artikel['isi'] }}</div>
                @if ($artikel['sumber'])<p class="nw-meta">{{ __('news::news.situs.sumber') }}: @if ($artikel['sumber']['url'])<a href="{{ $artikel['sumber']['url'] }}" rel="nofollow noopener" target="_blank">{{ $artikel['sumber']['nama'] }}</a>@else{{ $artikel['sumber']['nama'] }}@endif</p>@endif
                @if ($artikel['tag'] || $artikel['topik'])
                    <ul class="nw-chips" data-artikel-tag>
                        @foreach ($artikel['topik'] as $t)<li><a href="{{ $t['url'] }}" class="nw-chip-topik">{{ $t['judul'] }}</a></li>@endforeach
                        @foreach ($artikel['tag'] as $t)<li><a href="{{ $t['url'] }}">#{{ $t['nama'] }}</a></li>@endforeach
                    </ul>
                @endif
                <div class="nw-share" data-bagikan><span>@include('theme::partials.icon', ['i' => 'share']){{ __('news::news.situs.bagikan') }}</span>
                    @foreach ($bagikan as $k => $u)<a href="{{ $u }}" target="_blank" rel="noopener" class="nw-share-{{ $k }}">{{ __('news::news.situs.bagikan_ke.'.$k) }}</a>@endforeach</div>
                @if ($artikel['profil'])
                    <aside class="nw-author" data-artikel-penulis>
                        @if ($artikel['profil']['foto'])<img src="{{ $artikel['profil']['foto'] }}" alt="" class="nw-avatar">@endif
                        <div><a href="{{ $artikel['profil']['url'] }}"><strong>{{ $artikel['profil']['nama'] }}</strong></a>
                            @if ($artikel['profil']['jabatan'])<p class="nw-meta">{{ $artikel['profil']['jabatan'] }}</p>@endif
                            @if ($artikel['profil']['bio'])<p>{{ $artikel['profil']['bio'] }}</p>@endif</div>
                    </aside>
                @endif
            </article>
            <x-news::iklan posisi="bawah_artikel" />
            @if ($terkait)
                <section data-terkait>
                    <h2 class="nw-section-title">{{ __('news::news.situs.terkait') }}</h2>
                    <div class="nw-grid nw-grid-4">@foreach ($terkait as $a)@include('theme::partials.card', ['a' => $a, 'gaya' => 'kecil'])@endforeach</div>
                </section>
            @endif
            @include('theme::partials.komentar')
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
