@extends(theme_layout($layout ?? null, 'contact'))

@section('content')
    @include('theme::partials.page-head', [
        'eyebrow' => $kontak['nama'],
        'heading' => __('siakad::siakad.situs.contact'),
        'lead' => __('siakad::siakad.situs.contact_lead'),
    ])

    <section class="ex-wrap ex-section ex-section-tight">
        <div @class(['ex-contact', 'ex-contact-map' => $kontak['peta']])>
            <div class="ex-contact-list">
                @if ($kontak['alamat'])
                    <div class="ex-card ex-contact-item">
                        <span class="ex-contact-icon ex-ci-1" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z" fill="currentColor"/></svg></span>
                        <div><h2>{{ __('siakad::siakad.situs.address') }}</h2><p class="ex-pre">{{ $kontak['alamat'] }}</p></div>
                    </div>
                @endif
                @if ($kontak['telepon'])
                    <div class="ex-card ex-contact-item">
                        <span class="ex-contact-icon ex-ci-2" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1L6.6 10.8Z" fill="currentColor"/></svg></span>
                        <div><h2>{{ __('siakad::siakad.situs.phone') }}</h2><p><a href="tel:{{ $kontak['telepon'] }}" dir="ltr">{{ $kontak['telepon'] }}</a></p></div>
                    </div>
                @endif
                @if ($kontak['whatsapp'])
                    <div class="ex-card ex-contact-item">
                        <span class="ex-contact-icon ex-ci-3" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l2 .9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z" fill="currentColor"/></svg></span>
                        <div><h2>{{ __('siakad::siakad.situs.whatsapp') }}</h2><p><a href="{{ $kontak['whatsapp_url'] }}" target="_blank" rel="noopener" dir="ltr">{{ $kontak['whatsapp'] }}</a></p></div>
                    </div>
                @endif
                @if ($kontak['email'])
                    <div class="ex-card ex-contact-item">
                        <span class="ex-contact-icon ex-ci-4" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm8 7L4 6v2l8 5 8-5V6l-8 5Z" fill="currentColor"/></svg></span>
                        <div><h2>{{ __('siakad::siakad.situs.email') }}</h2><p><a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></p></div>
                    </div>
                @endif
                @if ($kontak['website'])
                    <div class="ex-card ex-contact-item">
                        <span class="ex-contact-icon ex-ci-5" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm6.9 6h-2.9a15.7 15.7 0 0 0-1.4-3.6A8 8 0 0 1 18.9 8ZM12 4c.8 1.2 1.5 2.5 1.9 4h-3.8c.4-1.4 1.1-2.8 1.9-4ZM4.3 14a8 8 0 0 1 0-4h3.4a16.5 16.5 0 0 0 0 4H4.3Zm.8 2h3a15.7 15.7 0 0 0 1.3 3.6A8 8 0 0 1 5.1 16Zm3-8h-3a8 8 0 0 1 4.3-3.6C8.8 5.5 8.4 6.7 8.1 8ZM12 20c-.8-1.2-1.5-2.5-1.9-4h3.8c-.4 1.5-1.1 2.8-1.9 4Zm2.3-6H9.7a14.7 14.7 0 0 1 0-4h4.6a14.7 14.7 0 0 1 0 4Zm.3 5.6c.6-1.1 1.1-2.3 1.4-3.6h2.9a8 8 0 0 1-4.3 3.6Zm1.7-5.6a16.5 16.5 0 0 0 0-4h3.4a8 8 0 0 1 0 4h-3.4Z" fill="currentColor"/></svg></span>
                        <div><h2>{{ __('siakad::siakad.situs.website') }}</h2><p><a href="{{ $kontak['website'] }}" target="_blank" rel="noopener" dir="ltr">{{ $kontak['website'] }}</a></p></div>
                    </div>
                @endif
                @if ($kontak['jam'])
                    <div class="ex-card ex-contact-item">
                        <span class="ex-contact-icon ex-ci-6" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 10.4 3.5 2.1-.8 1.3L11 13V7h2v5.4Z" fill="currentColor"/></svg></span>
                        <div><h2>{{ __('siakad::siakad.situs.hours') }}</h2><p class="ex-pre">{{ $kontak['jam'] }}</p></div>
                    </div>
                @endif
            </div>

            @if ($kontak['peta'])
                <div class="ex-map">
                    <iframe src="{{ $kontak['peta'] }}" title="{{ __('siakad::siakad.situs.map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            @endif
        </div>
    </section>
@endsection
