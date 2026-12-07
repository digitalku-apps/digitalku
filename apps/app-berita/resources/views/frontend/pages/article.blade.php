{{-- Fallback article page (theme contract: theme::pages.article).
     Vars: $artikel (card + isi, gambar_kredit, galeri, video, dateline, sumber, diperbarui_label, tag, topik, profil), $terkait, $populer, $bagikan, $pratinjau,
     $komentar {tampil, terbuka, url, jumlah, daftar: list {id, nama, redaksi, isi (escaped HTML), waktu, waktu_label, balasan}}. --}}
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
    <x-news::iklan posisi="bawah_artikel" />
    @if ($komentar['tampil'] && ! $pratinjau)
        <section id="komentar" data-komentar>
            <h2>{{ __('news::news.komentar.situs.judul', ['n' => $komentar['jumlah']]) }}</h2>
            @if (session('komentar_status'))<p role="status" data-komentar-status>{{ session('komentar_status') }}</p>@endif
            @if ($errors->komentar->any())<div role="alert">@foreach ($errors->komentar->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
            @foreach ($komentar['daftar'] as $k)
                <div data-komentar-item="{{ $k['id'] }}">
                    <p class="fb-meta"><strong>{{ $k['nama'] }}</strong>@if ($k['redaksi']) · {{ __('news::news.komentar.situs.redaksi') }}@endif · <time datetime="{{ $k['waktu'] }}">{{ $k['waktu_label'] }}</time></p>
                    <p>{{ $k['isi'] }}</p>
                    @foreach ($k['balasan'] as $b)
                        <div style="margin-inline-start:2rem" data-komentar-balasan="{{ $b['id'] }}">
                            <p class="fb-meta"><strong>{{ $b['nama'] }}</strong>@if ($b['redaksi']) · {{ __('news::news.komentar.situs.redaksi') }}@endif · <time datetime="{{ $b['waktu'] }}">{{ $b['waktu_label'] }}</time></p>
                            <p>{{ $b['isi'] }}</p>
                        </div>
                    @endforeach
                </div>
            @endforeach
            @if ($komentar['terbuka'])
                <form method="post" action="{{ $komentar['url'] }}" data-komentar-form>
                    @csrf
                    <p style="position:absolute;inset-inline-start:-9999px" aria-hidden="true"><label>Website <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label></p>
                    @if ($komentar['daftar'])
                        <p><label>{{ __('news::news.komentar.situs.balas') }}
                            <select name="parent_id"><option value="">{{ __('news::news.komentar.situs.komentar_baru') }}</option>@foreach ($komentar['daftar'] as $k)<option value="{{ $k['id'] }}" @selected(old('parent_id') == $k['id'])>{{ $k['nama'] }}</option>@endforeach</select></label></p>
                    @endif
                    <p><label>{{ __('news::news.komentar.situs.nama') }} <input type="text" name="nama" value="{{ old('nama') }}" required maxlength="100"></label></p>
                    <p><label>{{ __('news::news.komentar.situs.email') }} <input type="email" name="email" value="{{ old('email') }}" required maxlength="150"></label> <small>{{ __('news::news.komentar.situs.email_privat') }}</small></p>
                    <p><label>{{ __('news::news.komentar.situs.isi') }}<br><textarea name="isi" rows="4" cols="60" required maxlength="3000">{{ old('isi') }}</textarea></label></p>
                    <p><button type="submit">{{ __('news::news.komentar.situs.kirim') }}</button></p>
                </form>
            @else
                <p class="fb-meta" data-komentar-tutup>{{ __('news::news.komentar.situs.ditutup') }}</p>
            @endif
        </section>
    @endif
    <x-news::iklan posisi="sidebar" />
    @if ($terkait)<section data-terkait><h2>{{ __('news::news.situs.terkait') }}</h2>@foreach ($terkait as $a)@include('frontend.partials.card', ['a' => $a])@endforeach</section>@endif
@endsection
