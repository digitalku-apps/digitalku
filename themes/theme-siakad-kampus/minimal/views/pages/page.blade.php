@extends(theme_layout($layout ?? null, 'page'))

@section('content')
    <article class="ed-article">
        <header class="ed-article-head ed-wrap">
            <p class="ed-eyebrow">{{ setting('general.identity.short_name') ?: setting('general.identity.name') }}</p>
            <h1 class="ed-title">{{ $halaman['judul'] }}</h1>
            @if ($halaman['diperbarui'] ?? null)<p class="ed-meta">{{ __('siakad::siakad.situs.updated', ['date' => $halaman['diperbarui']]) }}</p>@endif
        </header>
        @if ($halaman['gambar'])
            <figure class="ed-figure ed-wrap"><img src="{{ $halaman['gambar'] }}" alt=""></figure>
        @endif
        <div class="ed-wrap">
            <div class="ed-measure ed-prose @if (theme_option('drop_cap', true)) has-dropcap @endif">{{ $halaman['isi'] }}</div>
        </div>
    </article>
@endsection
