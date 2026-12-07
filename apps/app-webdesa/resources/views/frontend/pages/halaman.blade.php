{{-- Fallback static page (theme contract: theme::pages.halaman). Vars: $halaman {judul, isi (sanitised HtmlString|null), diperbarui}, $layout (theme layout or null). --}}
@extends(theme_layout($layout ?? null, 'halaman'))

@section('content')
    <article data-halaman>
        <h1>{{ $halaman['judul'] }}</h1>
        @if ($halaman['isi'])<div data-halaman-isi>{{ $halaman['isi'] }}</div>@endif
        @if ($halaman['diperbarui'])<p class="fb-meta">{{ __('desa::desa.situs.diperbarui', ['waktu' => $halaman['diperbarui']]) }}</p>@endif
    </article>
@endsection
