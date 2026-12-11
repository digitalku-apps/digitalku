<div class="wd-topbar">
    <div class="wd-container wd-topbar-inner">
        @if ($desa['kontak']['telepon'])<a href="tel:{{ preg_replace('/[^0-9+]/', '', $desa['kontak']['telepon']) }}" dir="ltr">@include('theme::partials.icon', ['i' => 'phone']){{ $desa['kontak']['telepon'] }}</a>@endif
        @if ($desa['kontak']['jam_layanan'])<span>@include('theme::partials.icon', ['i' => 'clock']){{ $desa['kontak']['jam_layanan'] }}</span>@endif
        <x-dk::locale-links class="wd-locales" />
    </div>
</div>
<header class="wd-header">
    <div class="wd-container wd-header-inner">
        <a href="{{ $desa['tautan']['beranda'] }}" class="wd-brand">
            @if ($logo = setting('branding.logos.logo_light'))
                <img src="{{ $logo }}" alt="" class="wd-brand-logo">
            @else
                <span class="wd-brand-mark" aria-hidden="true">@include('theme::partials.icon', ['i' => 'compass'])</span>
            @endif
            <span class="wd-brand-text">
                <span class="wd-brand-name">{{ $desa['nama'] }}</span>
                @if ($desa['wilayah'])<span class="wd-brand-sub">{{ $desa['wilayah'] }}</span>@endif
            </span>
        </a>
        <a href="{{ $desa['tautan']['layanan'] }}" class="wd-btn wd-btn-header">@include('theme::partials.icon', ['i' => 'file-text']){{ __('desa::desa.situs.menu_layanan') }}</a>
    </div>
    <nav class="wd-nav" aria-label="{{ __('desa::desa.situs.menu') }}" data-desa-menu>
        <div class="wd-container">
            <details class="wd-nav-toggle"><summary>@include('theme::partials.icon', ['i' => 'menu']){{ __('desa::desa.situs.menu') }}</summary></details>
            <ul class="wd-nav-list">
                @foreach ($desa['menu'] as $m)
                    @if ($m['utama'] ?? $loop->index < 6)
                        <li><a href="{{ $m['url'] }}" @if (url()->current() === $m['url']) aria-current="page" @endif>{{ $m['label'] }}</a></li>
                    @endif
                @endforeach
                <li class="wd-nav-more">
                    <button type="button" class="wd-nav-more-btn" aria-haspopup="true">{{ __('desa::desa.situs.menu_lainnya') }} <span aria-hidden="true">▾</span></button>
                    <ul class="wd-nav-sub">
                        @foreach ($desa['menu'] as $m)
                            @unless ($m['utama'] ?? $loop->index < 6)
                                <li><a href="{{ $m['url'] }}" @if (url()->current() === $m['url']) aria-current="page" @endif>{{ $m['label'] }}</a></li>
                            @endunless
                        @endforeach
                        @foreach (menu('header') as $item)
                            <li><a href="{{ $item['url'] }}" @if ($item['target']) target="{{ $item['target'] }}" @endif>{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
</header>
@if ($desa['pengumuman_sematan'])
    <div class="wd-sematan" data-desa-sematan>
        <div class="wd-container wd-sematan-inner">
            <strong>@include('theme::partials.icon', ['i' => 'megaphone']){{ __('desa::desa.situs.menu_pengumuman') }}</strong>
            @foreach ($desa['pengumuman_sematan'] as $p)<a href="{{ $p['url'] }}">{{ $p['judul'] }}</a>@endforeach
        </div>
    </div>
@endif
