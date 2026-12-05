@extends(theme_layout($layout ?? null, 'products'))

@section('content')
    <nav class="tk-crumbs" aria-label="{{ __('shop::shop.situs.breadcrumb') }}">
        <ol>
            <li><a href="{{ $toko['tautan']['beranda'] }}">{{ __('shop::shop.situs.beranda') }}</a></li>
            @if ($kategori)
                <li><a href="{{ $toko['tautan']['produk'] }}">{{ __('shop::shop.situs.produk') }}</a></li>
                @if ($kategori['induk'])<li><a href="{{ $kategori['induk']['url'] }}">{{ $kategori['induk']['nama'] }}</a></li>@endif
                <li aria-current="page">{{ $kategori['nama'] }}</li>
            @else
                <li aria-current="page">{{ __('shop::shop.situs.produk') }}</li>
            @endif
        </ol>
    </nav>

    <header class="tk-page-head">
        <h1>{{ $judul }}</h1>
        @if ($kategori && (string) $kategori['deskripsi'] !== '')
            <div class="tk-prose tk-page-lead">{{ $kategori['deskripsi'] }}</div>
        @endif
        @if ($kategori && $kategori['anak'])
            <ul class="tk-chips">
                @foreach ($kategori['anak'] as $a)
                    <li><a href="{{ $a['url'] }}" class="tk-chip">{{ $a['nama'] }}</a></li>
                @endforeach
            </ul>
        @endif
    </header>

    <div class="tk-catalog">
        <aside class="tk-filters">
            <details class="tk-filter-box" open>
                <summary>{{ __('shop::shop.situs.filter') }}</summary>
                <form method="get" action="{{ $aksi }}" role="search" id="tk-filter" data-filter-produk>
                    <label class="tk-field">
                        <span>{{ __('shop::shop.situs.cari') }}</span>
                        <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('shop::shop.situs.cari_placeholder') }}">
                    </label>
                    @if ($opsi['merek'])
                        <label class="tk-field">
                            <span>{{ __('shop::shop.situs.merek') }}</span>
                            <select name="merek">
                                <option value="">{{ __('shop::shop.situs.semua_merek') }}</option>
                                @foreach ($opsi['merek'] as $m)<option value="{{ $m['slug'] }}" @selected($filter['merek'] === $m['slug'])>{{ $m['nama'] }}</option>@endforeach
                            </select>
                        </label>
                    @endif
                    <fieldset class="tk-field">
                        <legend>{{ __('shop::shop.situs.harga') }}</legend>
                        <div class="tk-range">
                            <input type="number" name="min" min="0" step="1000" value="{{ $filter['min'] ?: '' }}" placeholder="{{ __('shop::shop.situs.harga_min') }}" aria-label="{{ __('shop::shop.situs.harga_min') }}">
                            <span aria-hidden="true">–</span>
                            <input type="number" name="max" min="0" step="1000" value="{{ $filter['max'] ?: '' }}" placeholder="{{ __('shop::shop.situs.harga_max') }}" aria-label="{{ __('shop::shop.situs.harga_max') }}">
                        </div>
                    </fieldset>
                    <label class="tk-check"><input type="checkbox" name="tersedia" value="1" @checked($filter['tersedia'])> {{ __('shop::shop.situs.tersedia_saja') }}</label>
                    <div class="tk-filter-actions">
                        <button type="submit" class="tk-btn tk-btn-primary">{{ __('shop::shop.situs.terapkan') }}</button>
                        <a href="{{ $aksi }}" class="tk-btn tk-btn-ghost">{{ __('shop::shop.situs.reset') }}</a>
                    </div>
                </form>
            </details>
            @if ($toko['kategori'])
                <nav class="tk-filter-box tk-side-cats" aria-label="{{ __('shop::shop.situs.kategori') }}">
                    <h2>{{ __('shop::shop.situs.kategori') }}</h2>
                    <ul>
                        <li><a href="{{ $toko['tautan']['produk'] }}" @if (! $kategori) aria-current="page" @endif>{{ __('shop::shop.situs.semua_kategori') }}</a></li>
                        @foreach ($toko['kategori'] as $k)
                            <li>
                                <a href="{{ $k['url'] }}" @if ($kategori && $kategori['url'] === $k['url']) aria-current="page" @endif>{{ $k['nama'] }}</a>
                                @if ($k['anak'])
                                    <ul>
                                        @foreach ($k['anak'] as $a)
                                            <li><a href="{{ $a['url'] }}" @if ($kategori && $kategori['url'] === $a['url']) aria-current="page" @endif>{{ $a['nama'] }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </aside>

        <div class="tk-results">
            <div class="tk-toolbar">
                <p class="tk-muted">{{ __('shop::shop.situs.jumlah_produk', ['n' => $jumlah]) }}</p>
                <label class="tk-sort">
                    <span>{{ __('shop::shop.situs.urut') }}</span>
                    <select name="urut" form="tk-filter" onchange="this.form.requestSubmit()">
                        @foreach ($opsi['urut'] as $k => $l)<option value="{{ $k }}" @selected($filter['urut'] === $k)>{{ $l }}</option>@endforeach
                    </select>
                </label>
            </div>

            @if ($produk)
                <div class="tk-grid tk-grid-3">
                    @foreach ($produk as $p)
                        @include('theme::partials.product-card', ['p' => $p])
                    @endforeach
                </div>
            @else
                <p class="tk-empty">{{ __('shop::shop.situs.produk_kosong') }}</p>
            @endif

            @if ($halaman['dari'] > 1)
                <nav class="tk-pager" aria-label="{{ __('shop::shop.situs.halaman', ['ke' => $halaman['ke'], 'dari' => $halaman['dari']]) }}">
                    @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" class="tk-btn tk-btn-ghost" rel="prev">{{ __('shop::shop.situs.sebelumnya') }}</a>@endif
                    <span class="tk-muted">{{ __('shop::shop.situs.halaman', ['ke' => $halaman['ke'], 'dari' => $halaman['dari']]) }}</span>
                    @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" class="tk-btn tk-btn-ghost" rel="next">{{ __('shop::shop.situs.berikutnya') }}</a>@endif
                </nav>
            @endif
        </div>
    </div>
@endsection
