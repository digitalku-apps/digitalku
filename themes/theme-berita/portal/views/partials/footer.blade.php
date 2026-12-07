<footer class="nw-footer">
    <div class="nw-container nw-footer-grid">
        <div>
            @include('theme::partials.brand')
            @if ($tentang = theme_option('footer_tentang'))<p class="nw-footer-about">{{ $tentang }}</p>@elseif ($portal['tagline'])<p class="nw-footer-about">{{ $portal['tagline'] }}</p>@endif
            <ul class="nw-footer-contact">
                @if ($address = setting('general.identity.address'))<li>{{ $address }}</li>@endif
                @if ($phone = setting('general.identity.phone'))<li>@include('theme::partials.icon', ['i' => 'phone'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a></li>@endif
                @if ($email = setting('general.identity.email'))<li>@include('theme::partials.icon', ['i' => 'mail'])<a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
            </ul>
        </div>
        <nav aria-label="{{ __('news::news.situs.rubrik') }}">
            <h2 class="nw-footer-title">{{ __('news::news.situs.rubrik') }}</h2>
            <ul class="nw-footer-list">@foreach ($portal['rubrik'] as $r)<li><a href="{{ $r['url'] }}">{{ $r['nama'] }}</a></li>@endforeach</ul>
        </nav>
        <nav aria-label="{{ __('news::news.situs.tautan') }}">
            <h2 class="nw-footer-title">{{ __('news::news.situs.tautan') }}</h2>
            <ul class="nw-footer-list">
                @foreach ($portal['halaman'] as $h)<li><a href="{{ $h['url'] }}">{{ $h['judul'] }}</a></li>@endforeach
                <li><a href="{{ $portal['tautan']['indeks'] }}">{{ __('news::news.situs.indeks') }}</a></li>
                <li><a href="{{ $portal['tautan']['kontak'] }}">{{ __('news::news.kontak.title') }}</a></li>
                <li><a href="{{ $portal['tautan']['rss'] }}">RSS</a></li>
                @foreach (menu('footer') as $item)<li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>@endforeach
            </ul>
        </nav>
    </div>
    <div class="nw-footer-bottom">
        <div class="nw-container nw-footer-bottom-inner">
            <p>&copy; {{ now()->year }} {{ $portal['nama'] }}</p>
            <x-dk::credit class="nw-credit" />
        </div>
    </div>
</footer>
