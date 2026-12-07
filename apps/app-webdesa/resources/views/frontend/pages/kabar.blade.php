{{-- Fallback news item (theme contract: theme::pages.kabar). Vars: $kabar (card + isi, gambar_keterangan), $terkait, $pratinjau. --}}
@extends(theme_layout($layout ?? null, 'kabar'))

@section('content')
    @if ($pratinjau)<p role="status" data-pratinjau style="background:#fef3c7;padding:.5rem 1rem">{{ __('desa::desa.situs.pratinjau') }}</p>@endif
    <article data-kabar-detail="{{ $kabar['id'] }}">
        @if ($kabar['kategori'])<a href="{{ $kabar['kategori']['url'] }}" class="fb-meta">{{ $kabar['kategori']['nama'] }}</a>@endif
        <h1>{{ $kabar['judul'] }}</h1>
        <p class="fb-meta"><time datetime="{{ $kabar['waktu'] }}">{{ $kabar['waktu_label'] }}</time>@if ($kabar['penulis']) · {{ $kabar['penulis'] }}@endif</p>
        @if ($kabar['gambar'])<figure style="margin:0"><img src="{{ $kabar['gambar'] }}" alt="{{ $kabar['gambar_keterangan'] ?? '' }}">@if ($kabar['gambar_keterangan'])<figcaption class="fb-meta">{{ $kabar['gambar_keterangan'] }}</figcaption>@endif</figure>@endif
        <div data-kabar-isi>{{ $kabar['isi'] }}</div>
    </article>
    @if ($terkait)
        <section data-terkait><h2>{{ __('desa::desa.situs.kabar_lain') }}</h2>@foreach ($terkait as $k)@include('frontend.partials.kabar-card', ['k' => $k])@endforeach</section>
    @endif
@endsection
