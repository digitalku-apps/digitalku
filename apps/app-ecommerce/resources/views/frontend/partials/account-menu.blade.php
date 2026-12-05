{{-- Account navigation. $menuAkun: list of {label, url, aktif}. --}}
<nav aria-label="{{ __('shop::shop.akun.title') }}" data-akun-menu>
    <ul>
        @foreach ($menuAkun as $m)
            <li><a href="{{ $m['url'] }}" @if ($m['aktif']) aria-current="page" @endif>{{ $m['label'] }}</a></li>
        @endforeach
    </ul>
</nav>
