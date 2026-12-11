@extends(theme_layout($layout ?? null, 'kabar-list'))

@section('content')
    <header class="wd-page-head"><h1>{{ $judul }}</h1></header>
    @if ($kategori)<nav class="wd-chips" aria-label="{{ __('desa::desa.kategori.title') }}">@foreach ($kategori as $c)<a href="{{ $c['url'] }}" class="wd-chip" @if (url()->current() === $c['url']) aria-current="page" @endif>{{ $c['nama'] }}</a>@endforeach</nav>@endif
    @if ($kabar)
        <div class="wd-cards">@foreach ($kabar as $k)@include('theme::partials.kabar-card', ['k' => $k])@endforeach</div>
    @else
        <p class="wd-empty" data-kabar-kosong>{{ __('desa::desa.situs.kosong') }}</p>
    @endif
    @include('theme::partials.pagination')
@endsection
