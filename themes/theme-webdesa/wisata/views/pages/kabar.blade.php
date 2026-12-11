@extends(theme_layout($layout ?? null, 'kabar'))

@section('content')
    @if ($pratinjau)<p role="status" class="wd-notice" data-pratinjau>{{ __('desa::desa.situs.pratinjau') }}</p>@endif
    <article class="wd-article" data-kabar-detail="{{ $kabar['id'] }}">
        <header class="wd-page-head">
            @if ($kabar['kategori'])<a href="{{ $kabar['kategori']['url'] }}" class="wd-chip">{{ $kabar['kategori']['nama'] }}</a>@endif
            <h1>{{ $kabar['judul'] }}</h1>
            <p class="wd-meta"><time datetime="{{ $kabar['waktu'] }}">{{ $kabar['waktu_label'] }}</time>@if ($kabar['penulis']) · {{ $kabar['penulis'] }}@endif</p>
        </header>
        @if ($kabar['gambar'])
            <figure class="wd-figure"><img src="{{ $kabar['gambar'] }}" alt="{{ $kabar['gambar_keterangan'] ?? '' }}">@if ($kabar['gambar_keterangan'])<figcaption>{{ $kabar['gambar_keterangan'] }}</figcaption>@endif</figure>
        @endif
        <div class="wd-prose" data-kabar-isi>{{ $kabar['isi'] }}</div>
    </article>
    @if ($terkait)
        <section class="wd-section" data-terkait>
            <h2>{{ __('desa::desa.situs.kabar_lain') }}</h2>
            <div class="wd-cards wd-cards-3">@foreach ($terkait as $k)@include('theme::partials.kabar-card', ['k' => $k])@endforeach</div>
        </section>
    @endif
@endsection
