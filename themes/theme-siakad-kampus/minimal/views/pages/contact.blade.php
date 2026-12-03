@extends(theme_layout($layout ?? null, 'contact'))

@section('content')
    <section class="ed-pagehead">
        <div class="ed-wrap"><div class="ed-pagehead-inner">
            <p class="ed-eyebrow">{{ $kontak['nama'] }}</p>
            <h1 class="ed-title">{{ __('siakad::siakad.situs.contact') }}</h1>
            <p class="ed-lede">{{ __('siakad::siakad.situs.contact_lead') }}</p>
        </div></div>
    </section>
    <section class="ed-section ed-section-tight">
        <div class="ed-wrap ed-contact @if ($kontak['peta']) has-map @endif">
            <dl class="ed-contact-list">
                @if ($kontak['alamat'])
                    <div><dt class="ed-eyebrow">{{ __('siakad::siakad.situs.address') }}</dt><dd class="ed-pre">{{ $kontak['alamat'] }}</dd></div>
                @endif
                @if ($kontak['telepon'])
                    <div><dt class="ed-eyebrow">{{ __('siakad::siakad.situs.phone') }}</dt><dd><a href="tel:{{ $kontak['telepon'] }}" dir="ltr">{{ $kontak['telepon'] }}</a></dd></div>
                @endif
                @if ($kontak['whatsapp'])
                    <div><dt class="ed-eyebrow">{{ __('siakad::siakad.situs.whatsapp') }}</dt><dd><a href="{{ $kontak['whatsapp_url'] }}" target="_blank" rel="noopener" dir="ltr">{{ $kontak['whatsapp'] }}</a></dd></div>
                @endif
                @if ($kontak['email'])
                    <div><dt class="ed-eyebrow">{{ __('siakad::siakad.situs.email') }}</dt><dd><a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></dd></div>
                @endif
                @if ($kontak['website'])
                    <div><dt class="ed-eyebrow">{{ __('siakad::siakad.situs.website') }}</dt><dd><a href="{{ $kontak['website'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', rtrim($kontak['website'], '/')) }}</a></dd></div>
                @endif
                @if ($kontak['jam'])
                    <div><dt class="ed-eyebrow">{{ __('siakad::siakad.situs.hours') }}</dt><dd class="ed-pre">{{ $kontak['jam'] }}</dd></div>
                @endif
            </dl>
            @if ($kontak['peta'])
                <figure class="ed-map">
                    <iframe src="{{ $kontak['peta'] }}" title="{{ __('siakad::siakad.situs.map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <figcaption class="ed-eyebrow">{{ __('siakad::siakad.situs.map') }}</figcaption>
                </figure>
            @endif
        </div>
    </section>
@endsection
