{{-- Fallback news list (theme contract: theme::pages.kabar-list). Vars: $judul, $kabar (cards), $kategori (nama, url), $halaman. --}}
@extends(theme_layout($layout ?? null, 'kabar-list'))

@section('content')
    <h1>{{ $judul }}</h1>
    @if ($kategori)<nav class="fb-nav">@foreach ($kategori as $c)<a href="{{ $c['url'] }}">{{ $c['nama'] }}</a>@endforeach</nav>@endif
    @forelse ($kabar as $k)
        @include('frontend.partials.kabar-card', ['k' => $k])
    @empty
        <p class="fb-meta" data-kabar-kosong>{{ __('desa::desa.situs.kosong') }}</p>
    @endforelse
    @include('frontend.partials.pagination')
@endsection
