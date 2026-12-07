{{-- Fallback public documents (theme contract: theme::pages.dokumen). Vars: $dokumen (judul, kategori, kategori_label, nomor, tahun, tanggal, deskripsi, ukuran, unduhan, url),
     $kategori (kode, nama, aktif), $tahun_opsi (list int), $filter (kategori, tahun, aksi), $semua_url, $halaman. Keep the GET form fields kategori & tahun. --}}
@extends(theme_layout($layout ?? null, 'dokumen'))

@section('content')
    <h1>{{ __('desa::desa.situs.dokumen_publik') }}</h1>
    <form method="get" action="{{ $filter['aksi'] }}" data-dokumen-filter style="display:flex;gap:.5rem;flex-wrap:wrap;margin-block-end:1rem">
        <select name="kategori" aria-label="{{ __('desa::desa.dokumen.kategori') }}">
            <option value="">{{ __('desa::desa.situs.semua') }}</option>
            @foreach ($kategori as $k)<option value="{{ $k['kode'] }}" @selected($k['aktif'])>{{ $k['nama'] }}</option>@endforeach
        </select>
        <select name="tahun" aria-label="{{ __('desa::desa.dokumen.tahun') }}">
            <option value="">{{ __('desa::desa.situs.semua') }}</option>
            @foreach ($tahun_opsi as $t)<option value="{{ $t }}" @selected($filter['tahun'] === $t)>{{ $t }}</option>@endforeach
        </select>
        <button type="submit">{{ __('desa::desa.situs.saring') }}</button>
    </form>
    @forelse ($dokumen as $d)
        <article data-dokumen style="border-block-end:1px solid #e5e7eb;padding-block:.75rem">
            <div class="fb-meta">{{ $d['kategori_label'] }}@if ($d['nomor']) · {{ $d['nomor'] }}@endif @if ($d['tanggal']) · {{ $d['tanggal'] }}@elseif ($d['tahun']) · {{ $d['tahun'] }}@endif</div>
            <strong>{{ $d['judul'] }}</strong>
            @if ($d['deskripsi'])<p style="margin:.25rem 0">{{ $d['deskripsi'] }}</p>@endif
            <div><a href="{{ $d['url'] }}" data-dokumen-unduh>{{ __('desa::desa.situs.unduh') }}</a>
                <span class="fb-meta">@if ($d['ukuran']){{ $d['ukuran'] }} · @endif{{ trans_choice('desa::desa.situs.jumlah_unduhan', $d['unduhan'], ['n' => $d['unduhan']]) }}</span></div>
        </article>
    @empty
        <p class="fb-meta" data-list-kosong>{{ __('desa::desa.situs.kosong') }}</p>
    @endforelse
    @include('frontend.partials.pagination')
@endsection
