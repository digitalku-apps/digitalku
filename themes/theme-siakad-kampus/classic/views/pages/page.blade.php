@extends(theme_layout($layout ?? null, 'page'))

@section('content')
    @include('theme::partials.page-head', [
        'heading' => $halaman['judul'],
        'meta' => ! empty($halaman['diperbarui']) ? __('siakad::siakad.situs.updated', ['date' => $halaman['diperbarui']]) : null,
    ])
    <div class="cl-container cl-section cl-with-sidebar">
        <article class="cl-content">
            @if (! empty($halaman['gambar']))
                <figure class="cl-figure-img"><img src="{{ $halaman['gambar'] }}" alt=""></figure>
            @endif
            <div class="cl-prose">{{ $halaman['isi'] }}</div>
        </article>
        @include('theme::partials.sidebar')
    </div>
@endsection
