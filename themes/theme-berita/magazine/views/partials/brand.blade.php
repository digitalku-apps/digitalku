<a href="{{ $portal['tautan']['beranda'] }}" class="nw-brand">
    @if ($logo = setting('branding.logos.logo_light'))
        <img src="{{ $logo }}" alt="{{ $portal['nama'] }}" class="nw-brand-logo">
    @else
        <span class="nw-brand-name">{{ $portal['nama'] }}</span>
    @endif
</a>
