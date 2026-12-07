{{-- Fallback article list (theme contract: theme::pages.list) for section, tag, topic, author, search and index.
     Vars: $jenis (rubrik|tag|topik|penulis|cari|indeks), $judul, $artikel (cards), $halaman {ke, dari, total, sebelum, berikut}, $populer,
     optional $deskripsi, $rubrik, $topik, $penulis, $q, $indeks, $rss. --}}
@extends(theme_layout($layout ?? null, 'list'))

@section('content')
    <h1>{{ $judul }}</h1>
    @if ($deskripsi ?? null)<p>{{ $deskripsi }}</p>@endif
    @if (($penulis ?? null) && $penulis['bio'])<p data-penulis-bio>{{ $penulis['bio'] }}</p>@endif
    @if ($jenis === 'cari')
        <form method="get" action="{{ $portal['tautan']['cari'] }}" role="search" data-form-cari><input type="search" name="q" value="{{ $q }}" minlength="2" required> <button type="submit">{{ __('news::news.situs.cari') }}</button></form>
    @endif
    @if ($jenis === 'indeks')
        <form method="get" action="{{ $indeks['aksi'] }}" data-form-indeks>
            <input type="date" name="tanggal" value="{{ $indeks['tanggal'] }}" max="{{ now(\App\News\Situs\Portal::zona())->format('Y-m-d') }}">
            <select name="rubrik"><option value="">{{ __('news::news.situs.semua_rubrik') }}</option>@foreach ($indeks['opsi_rubrik'] as $o)<option value="{{ $o['slug'] }}" @selected($indeks['rubrik'] === $o['slug'])>{{ $o['nama'] }}</option>@endforeach</select>
            <button type="submit">{{ __('news::news.situs.tampilkan') }}</button>
        </form>
    @endif
    @forelse ($artikel as $a)
        @include('frontend.partials.card', ['a' => $a])
    @empty
        <p data-list-kosong>{{ __('news::news.situs.kosong') }}</p>
    @endforelse
    @if ($halaman['dari'] > 1)
        <nav aria-label="{{ __('news::news.situs.halaman') }}">
            @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev">{{ __('news::news.situs.sebelumnya') }}</a>@endif
            {{ __('news::news.situs.halaman_dari', ['ke' => $halaman['ke'], 'dari' => $halaman['dari']]) }}
            @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next">{{ __('news::news.situs.berikutnya') }}</a>@endif
        </nav>
    @endif
@endsection
