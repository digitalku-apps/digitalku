{{-- Fallback population statistics (theme contract: theme::pages.statistik). Aggregates only.
     Vars: $ringkasan (penduduk, laki, perempuan, kk), $kategori (kode, judul, baris: kode, label, jumlah, laki, perempuan, persen, persen_label, lebar). --}}
@extends(theme_layout($layout ?? null, 'statistik'))

@section('content')
    <h1>{{ __('desa::desa.situs.menu_statistik') }}</h1>
    <div class="fb-grid" data-statistik-ringkasan>
        @foreach (['penduduk', 'laki', 'perempuan', 'kk'] as $k)
            <div style="border:1px solid #e5e7eb;border-radius:.5rem;padding:.75rem 1rem">
                <div class="fb-meta">{{ __('desa::desa.statistik.ringkasan_'.$k) }}</div>
                <strong style="font-size:1.5rem">{{ number_format($ringkasan[$k], 0, ',', '.') }}</strong>
            </div>
        @endforeach
    </div>
    @if ($ringkasan['penduduk'] === 0)
        <p class="fb-meta" data-statistik-kosong>{{ __('desa::desa.statistik.kosong') }}</p>
    @else
        @foreach ($kategori as $kat)
            <section data-statistik="{{ $kat['kode'] }}">
                <h2>{{ $kat['judul'] }}</h2>
                @foreach ($kat['baris'] as $b)
                    <div style="margin-block-end:.5rem">
                        <div>{{ $b['label'] }} <span class="fb-meta">— {{ number_format($b['jumlah'], 0, ',', '.') }} ({{ $b['persen_label'] }})</span></div>
                        <div style="background:#16a34a;border-radius:4px;block-size:.6rem;inline-size:{{ $b['lebar'] }}%"></div>
                    </div>
                @endforeach
            </section>
        @endforeach
    @endif
@endsection
