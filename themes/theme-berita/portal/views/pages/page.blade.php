@extends(theme_layout($layout ?? null, 'page'))

@section('content')
    <article class="nw-page">
        <h1>{{ $halaman['judul'] }}</h1>
        <div class="nw-prose" data-halaman-isi>{{ $halaman['isi'] }}</div>
        @if ($redaksi)
            <section class="nw-team" data-redaksi>
                <h2 class="nw-section-title">{{ __('news::news.situs.susunan_redaksi') }}</h2>
                <ul>
                    @foreach ($redaksi as $p)
                        <li>@if ($p['foto'])<img src="{{ $p['foto'] }}" alt="" class="nw-avatar">@endif
                            <a href="{{ $p['url'] }}"><strong>{{ $p['nama'] }}</strong></a>@if ($p['jabatan'])<span class="nw-meta">{{ $p['jabatan'] }}</span>@endif</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>
@endsection
