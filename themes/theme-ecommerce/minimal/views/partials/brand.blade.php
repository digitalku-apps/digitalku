<a href="{{ $toko['tautan']['beranda'] }}" class="tk-brand">
    @if ($logo = setting('branding.logos.logo_light'))
        <img src="{{ $logo }}" alt="" class="tk-brand-logo">
    @else
        <span class="tk-brand-mark" aria-hidden="true">@include('theme::partials.icon', ['i' => 'bag'])</span>
    @endif
    <span class="tk-brand-name">{{ $toko['nama'] }}</span>
</a>
