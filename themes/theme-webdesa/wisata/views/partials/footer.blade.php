<footer class="wd-footer">
    <div class="wd-container wd-footer-grid">
        <div>
            <p class="wd-footer-name">{{ $desa['nama'] }}</p>
            @if ($tentang = theme_option('footer_tentang'))<p>{{ $tentang }}</p>@elseif ($desa['wilayah'])<p>{{ $desa['wilayah'] }}</p>@endif
        </div>
        @if (array_filter($desa['kontak']))
        <div>
            <h2 class="wd-footer-title">{{ __('desa::desa.situs.menu_kontak') }}</h2>
            <ul class="wd-footer-list">
                @if ($desa['kontak']['alamat'])<li>{{ $desa['kontak']['alamat'] }}</li>@endif
                @if ($desa['kontak']['telepon'])<li dir="ltr">@include('theme::partials.icon', ['i' => 'phone']){{ $desa['kontak']['telepon'] }}</li>@endif
                @if ($desa['kontak']['email'])<li>@include('theme::partials.icon', ['i' => 'mail'])<a href="mailto:{{ $desa['kontak']['email'] }}">{{ $desa['kontak']['email'] }}</a></li>@endif
                @if ($desa['kontak']['jam_layanan'])<li>@include('theme::partials.icon', ['i' => 'clock']){{ $desa['kontak']['jam_layanan'] }}</li>@endif
            </ul>
        </div>
        @endif
        <nav aria-label="{{ __('desa::desa.situs.layanan_cepat') }}">
            <h2 class="wd-footer-title">{{ __('desa::desa.situs.menu_layanan') }}</h2>
            <ul class="wd-footer-list">
                <li><a href="{{ $desa['tautan']['layanan'] }}">{{ __('desa::desa.situs.ajukan_surat') }}</a></li>
                <li><a href="{{ $desa['tautan']['pengaduan'] }}">{{ __('desa::desa.situs.menu_pengaduan') }}</a></li>
                <li><a href="{{ $desa['tautan']['transparansi'] }}">{{ __('desa::desa.situs.menu_transparansi') }}</a></li>
                <li><a href="{{ $desa['tautan']['statistik'] }}">{{ __('desa::desa.situs.menu_statistik') }}</a></li>
                <li><a href="{{ $desa['tautan']['rss'] }}">RSS</a></li>
                @foreach (menu('footer') as $item)<li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>@endforeach
            </ul>
        </nav>
    </div>
    <div class="wd-footer-bottom">
        <div class="wd-container wd-footer-bottom-inner">
            <p>&copy; {{ now()->year }} {{ $desa['nama'] }}</p>
            <x-dk::credit class="wd-credit" />
        </div>
    </div>
</footer>
