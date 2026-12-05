{{-- Fallback catalog (theme contract: theme::pages.products).
     Vars: $toko, $judul, $q, $filter {q, merek, min, max, urut, tersedia}, $aksi (GET URL of this list), $kategori {nama, url, gambar, deskripsi (HtmlString), induk {nama, url}|null, anak: list of {nama, url}}|null,
     $opsi {merek: list of {slug, nama}, urut: code => label}, $produk: list of product cards, $jumlah, $halaman {ke, dari, sebelum|null, berikut|null}, $paginator. --}}
@extends(theme_layout($layout ?? null, 'products'))

@section('content')
    <h1>{{ $judul }}</h1>
    @if ($kategori && $kategori['anak'])<p>@foreach ($kategori['anak'] as $a)<a href="{{ $a['url'] }}">{{ $a['nama'] }}</a> @endforeach</p>@endif
    <form method="get" action="{{ $aksi }}" role="search" data-filter-produk>
        <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('shop::shop.situs.cari') }}">
        <select name="merek"><option value="">{{ __('shop::shop.situs.semua_merek') }}</option>@foreach ($opsi['merek'] as $m)<option value="{{ $m['slug'] }}" @selected($filter['merek'] === $m['slug'])>{{ $m['nama'] }}</option>@endforeach</select>
        <input type="number" name="min" min="0" value="{{ $filter['min'] ?: '' }}" placeholder="{{ __('shop::shop.situs.harga_min') }}">
        <input type="number" name="max" min="0" value="{{ $filter['max'] ?: '' }}" placeholder="{{ __('shop::shop.situs.harga_max') }}">
        <select name="urut">@foreach ($opsi['urut'] as $k => $l)<option value="{{ $k }}" @selected($filter['urut'] === $k)>{{ $l }}</option>@endforeach</select>
        <label><input type="checkbox" name="tersedia" value="1" @checked($filter['tersedia'])> {{ __('shop::shop.situs.tersedia_saja') }}</label>
        <button type="submit">{{ __('shop::shop.situs.terapkan') }}</button>
    </form>
    <p>{{ __('shop::shop.situs.jumlah_produk', ['n' => $jumlah]) }}</p>
    @forelse ($produk as $p)
        <article data-produk="{{ $p['id'] }}">
            @if ($p['gambar'])<img src="{{ $p['gambar'] }}" alt="" width="160" loading="lazy">@endif
            <h2><a href="{{ $p['url'] }}">{{ $p['nama'] }}</a></h2>
            <p>{{ $p['harga'] }} @if ($p['harga_coret'])<s>{{ $p['harga_coret'] }}</s>@endif @unless ($p['tersedia'])<small>({{ __('shop::shop.situs.habis') }})</small>@endunless</p>
        </article>
    @empty
        <p>{{ __('shop::shop.situs.produk_kosong') }}</p>
    @endforelse
    {{ $paginator->links() }}
@endsection
