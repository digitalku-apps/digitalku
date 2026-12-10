<nav class="tk-nav" aria-label="{{ __('shop::shop.situs.menu') }}">
    <div class="tk-container">
        <details class="tk-nav-toggle">
            <summary>@include('theme::partials.icon', ['i' => 'menu']){{ __('shop::shop.situs.menu') }}</summary>
        </details>
        <ul class="tk-nav-list">
            @foreach (menu('header') as $item)
                <li @class(['tk-has-sub' => ! empty($item['children'])])>
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a>
                    @if (! empty($item['children']))
                        <ul class="tk-sub">
                            @foreach ($item['children'] as $child)
                                <li><a href="{{ $child['url'] }}" @if ($child['target']) target="{{ $child['target'] }}" @endif>{{ $child['label'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
            <li><a href="{{ $toko['tautan']['produk'] }}">{{ __('shop::shop.situs.semua_produk') }}</a></li>
            @foreach ($toko['kategori'] as $k)
                <li @class(['tk-has-sub' => $k['anak'] !== []])>
                    <a href="{{ $k['url'] }}" @if (url()->current() === $k['url']) aria-current="page" @endif>{{ $k['nama'] }}</a>
                    @if ($k['anak'] !== [])
                        <ul class="tk-sub">
                            @foreach ($k['anak'] as $a)
                                <li><a href="{{ $a['url'] }}" @if (url()->current() === $a['url']) aria-current="page" @endif>{{ $a['nama'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</nav>
