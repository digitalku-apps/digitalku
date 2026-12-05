{{-- Download rights. $daftar: list (see account-downloads), $nomor: show the order number. --}}
<ul class="dk-downloads">
    @foreach ($daftar as $u)
        <li data-unduh="{{ $u['status'] }}">
            <strong>{{ $u['nama'] }}</strong>@if ($u['varian']) — {{ $u['varian'] }}@endif
            @if ($nomor)
                · @if ($u['pesanan_url'])<a href="{{ $u['pesanan_url'] }}">{{ $u['nomor'] }}</a>@else{{ $u['nomor'] }}@endif
            @endif
            <br>
            @if ($u['url'])
                <a href="{{ $u['url'] }}" rel="nofollow" data-unduh-link>{{ __('shop::shop.unduhan.unduh') }}</a>
            @else
                <em>{{ $u['status_label'] }}</em>
            @endif
            <small>
                @if ($u['sisa'] !== null) · {{ __('shop::shop.unduhan.sisa', ['n' => $u['sisa']]) }}@endif
                @if ($u['kedaluwarsa']) · {{ __('shop::shop.unduhan.berlaku', ['waktu' => $u['kedaluwarsa']]) }}@endif
            </small>
        </li>
    @endforeach
</ul>
