<nav class="nw-nav" aria-label="{{ __('news::news.situs.rubrik') }}" data-portal-rubrik>
    <div class="nw-container">
        <details class="nw-nav-toggle"><summary>@include('theme::partials.icon', ['i' => 'menu']){{ __('news::news.situs.rubrik') }}</summary></details>
        <ul class="nw-nav-list">
            <li><a href="{{ $portal['tautan']['beranda'] }}" @if (url()->current() === $portal['tautan']['beranda']) aria-current="page" @endif>{{ __('news::news.situs.beranda') }}</a></li>
            @foreach ($portal['rubrik'] as $r)
                <li @class(['nw-has-sub' => $r['anak'] !== []])>
                    <a href="{{ $r['url'] }}" @if (url()->current() === $r['url']) aria-current="page" @endif>{{ $r['nama'] }}</a>
                    @if ($r['anak'] !== [])
                        <ul class="nw-sub">@foreach ($r['anak'] as $a)<li><a href="{{ $a['url'] }}">{{ $a['nama'] }}</a></li>@endforeach</ul>
                    @endif
                </li>
            @endforeach
            @foreach (menu('header') as $item)
                <li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>
            @endforeach
        </ul>
    </div>
</nav>
