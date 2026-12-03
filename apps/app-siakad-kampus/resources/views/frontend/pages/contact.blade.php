@extends(theme_layout($layout ?? null, 'contact'))

@section('content')
    <h1>{{ __('siakad::siakad.situs.contact') }}</h1>
    <p><strong>{{ $kontak['nama'] }}</strong></p>
    @if ($kontak['alamat'])<p style="white-space: pre-line">{{ $kontak['alamat'] }}</p>@endif
    <ul>
        @if ($kontak['telepon'])<li>{{ __('siakad::siakad.situs.phone') }}: <a href="tel:{{ $kontak['telepon'] }}">{{ $kontak['telepon'] }}</a></li>@endif
        @if ($kontak['whatsapp'])<li>WhatsApp: <a href="{{ $kontak['whatsapp_url'] }}">{{ $kontak['whatsapp'] }}</a></li>@endif
        @if ($kontak['email'])<li>{{ __('siakad::siakad.situs.email') }}: <a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></li>@endif
        @if ($kontak['website'])<li><a href="{{ $kontak['website'] }}">{{ $kontak['website'] }}</a></li>@endif
    </ul>
    @if ($kontak['jam'])<h2>{{ __('siakad::siakad.situs.hours') }}</h2><p style="white-space: pre-line">{{ $kontak['jam'] }}</p>@endif
    @if ($kontak['peta'])<iframe src="{{ $kontak['peta'] }}" title="{{ __('siakad::siakad.situs.map') }}" style="inline-size: 100%; block-size: 360px; border: 0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>@endif
@endsection
