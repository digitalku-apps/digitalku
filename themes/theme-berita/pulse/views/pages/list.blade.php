@extends(theme_layout($layout ?? null, 'list'))

@section('content')
    <div class="nw-columns">
        <div class="nw-primary">
            <header class="nw-page-head" @if (($rubrik ?? null) && ($rubrik['warna'] ?? null)) style="--nw-rubrik: {{ $rubrik['warna'] }}" @endif>
                @if (($penulis ?? null) && $penulis['foto'])<img src="{{ $penulis['foto'] }}" alt="" class="nw-avatar">@endif
                <h1>{{ $judul }}</h1>
                @if ($deskripsi ?? null)<p class="nw-lead">{{ $deskripsi }}</p>@endif
                @if (($penulis ?? null) && $penulis['jabatan'])<p class="nw-meta">{{ $penulis['jabatan'] }}</p>@endif
                @if (($penulis ?? null) && $penulis['bio'])<p data-penulis-bio>{{ $penulis['bio'] }}</p>@endif
                @if ($rss ?? null)<a href="{{ $rss }}" class="nw-meta">@include('theme::partials.icon', ['i' => 'rss'])RSS</a>@endif
            </header>
            @if ($jenis === 'cari')
                <form method="get" action="{{ $portal['tautan']['cari'] }}" role="search" class="nw-form nw-form-inline" data-form-cari>
                    <input type="search" name="q" value="{{ $q }}" minlength="2" required aria-label="{{ __('news::news.situs.cari') }}">
                    <button type="submit" class="nw-btn nw-btn-primary">{{ __('news::news.situs.cari') }}</button>
                </form>
            @endif
            @if ($jenis === 'indeks')
                <form method="get" action="{{ $indeks['aksi'] }}" class="nw-form nw-form-inline" data-form-indeks>
                    <input type="date" name="tanggal" value="{{ $indeks['tanggal'] }}" max="{{ $indeks['maks'] }}" aria-label="{{ __('news::news.situs.tanggal') }}">
                    <select name="rubrik" aria-label="{{ __('news::news.situs.rubrik') }}"><option value="">{{ __('news::news.situs.semua_rubrik') }}</option>@foreach ($indeks['opsi_rubrik'] as $o)<option value="{{ $o['slug'] }}" @selected($indeks['rubrik'] === $o['slug'])>{{ $o['nama'] }}</option>@endforeach</select>
                    <button type="submit" class="nw-btn nw-btn-primary">{{ __('news::news.situs.tampilkan') }}</button>
                </form>
            @endif
            <div class="nw-list">
                @forelse ($artikel as $a)
                    @include('theme::partials.card', ['a' => $a, 'gaya' => 'sedang'])
                @empty
                    <p class="nw-empty" data-list-kosong>{{ __('news::news.situs.kosong') }}</p>
                @endforelse
            </div>
            @include('theme::partials.pagination')
            @if ($jenis === 'indeks')
                <nav class="nw-pager">
                    @if ($indeks['sebelum'])<a href="{{ $indeks['sebelum'] }}" class="nw-btn">{{ __('news::news.situs.hari_sebelumnya') }}</a>@endif
                    @if ($indeks['berikut'])<a href="{{ $indeks['berikut'] }}" class="nw-btn">{{ __('news::news.situs.hari_berikutnya') }}</a>@endif
                </nav>
            @endif
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
