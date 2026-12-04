@extends(theme_layout($layout ?? null, 'contact'))

@section('content')
    @include('theme::partials.page-head', ['heading' => __('siakad::siakad.situs.contact')])
    <div class="cl-container cl-section cl-with-sidebar">
        <section class="cl-content">
            <p class="cl-lead">{{ __('siakad::siakad.situs.contact_lead') }}</p>
            <div class="cl-contact-card">
                <h2 class="cl-contact-name">{{ $kontak['nama'] }}</h2>
                <dl class="cl-contact-list">
                    @if ($kontak['alamat'])
                        <div>
                            <dt><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z"/></svg>{{ __('siakad::siakad.situs.address') }}</dt>
                            <dd class="cl-pre">{{ $kontak['alamat'] }}</dd>
                        </div>
                    @endif
                    @if ($kontak['telepon'])
                        <div>
                            <dt><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z"/></svg>{{ __('siakad::siakad.situs.phone') }}</dt>
                            <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $kontak['telepon']) }}" dir="ltr">{{ $kontak['telepon'] }}</a></dd>
                        </div>
                    @endif
                    @if ($kontak['whatsapp'])
                        <div>
                            <dt><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 20zm4.4-6c-.2-.1-1.4-.7-1.7-.8-.2-.1-.4-.1-.5.1l-.8 1c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.5-.4h-.5a.9.9 0 0 0-.6.3 2.7 2.7 0 0 0-.9 2c0 1.2.9 2.4 1 2.5.1.2 1.7 2.7 4.2 3.7 1.6.6 2.2.7 3 .6.5-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1l-.5-.5z"/></svg>{{ __('siakad::siakad.situs.whatsapp') }}</dt>
                            <dd><a href="{{ $kontak['whatsapp_url'] }}" target="_blank" rel="noopener" dir="ltr">{{ $kontak['whatsapp'] }}</a></dd>
                        </div>
                    @endif
                    @if ($kontak['email'])
                        <div>
                            <dt><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4a2 2 0 0 1-2-2V6c0-1.1.9-2 2-2zm8 7 8-5H4zm0 2L4 8v10h16V8z"/></svg>{{ __('siakad::siakad.situs.email') }}</dt>
                            <dd><a href="mailto:{{ $kontak['email'] }}">{{ $kontak['email'] }}</a></dd>
                        </div>
                    @endif
                    @if ($kontak['website'])
                        <div>
                            <dt><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm6.9 6h-2.9a15.7 15.7 0 0 0-1.4-3.6A8 8 0 0 1 18.9 8zM12 4c.8 1.2 1.5 2.5 1.9 4h-3.8c.4-1.4 1.1-2.8 1.9-4zM4.3 14a8 8 0 0 1 0-4h3.4a16.5 16.5 0 0 0 0 4zm.8 2h2.9c.3 1.3.8 2.5 1.4 3.6A8 8 0 0 1 5.1 16zM8 8H5.1a8 8 0 0 1 4.3-3.6C8.8 5.5 8.4 6.7 8 8zm4 12c-.8-1.2-1.5-2.5-1.9-4h3.8c-.4 1.4-1.1 2.8-1.9 4zm2.3-6H9.7a14.7 14.7 0 0 1 0-4h4.6a14.7 14.7 0 0 1 0 4zm.3 5.6c.6-1.1 1.1-2.3 1.4-3.6h2.9a8 8 0 0 1-4.3 3.6zm1.7-5.6a16.5 16.5 0 0 0 0-4h3.4a8 8 0 0 1 0 4z"/></svg>{{ __('siakad::siakad.situs.website') }}</dt>
                            <dd><a href="{{ $kontak['website'] }}" target="_blank" rel="noopener" dir="ltr">{{ $kontak['website'] }}</a></dd>
                        </div>
                    @endif
                    @if ($kontak['jam'])
                        <div>
                            <dt><svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm.5-13H11v6l5.2 3.2.8-1.3-4.5-2.7z"/></svg>{{ __('siakad::siakad.situs.hours') }}</dt>
                            <dd class="cl-pre">{{ $kontak['jam'] }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
            @if ($kontak['peta'])
                <section class="cl-map">
                    <h2 class="cl-section-title">{{ __('siakad::siakad.situs.map') }}</h2>
                    <iframe src="{{ $kontak['peta'] }}" title="{{ __('siakad::siakad.situs.map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </section>
            @endif
        </section>
        @include('theme::partials.sidebar', ['hideContact' => true])
    </div>
@endsection
