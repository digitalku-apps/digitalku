{{-- PMB status check (app contract: $nomor, $tanggalLahir, $dicari, $hasil array|null, $terdaftar, $aksi, $formulir, $tautan). --}}
@extends(theme_layout($layout ?? null, 'pmb'))

@section('content')
    @include('theme::partials.page-head', [
        'heading' => __('siakad::siakad.pmb.status_title'),
        'crumbs' => [[__('siakad::siakad.pmb.public_title'), $formulir]],
    ])
    <div class="cl-container cl-section cl-with-sidebar">
        <div class="cl-content">
            @if ($terdaftar)
                <div class="cl-alert cl-alert-success" role="status" data-pmb-registered>
                    <p class="cl-alert-title">{{ __('siakad::siakad.pmb.registered', ['nomor' => $terdaftar]) }}</p>
                    <p>{{ __('siakad::siakad.pmb.registered_help') }}</p>
                </div>
            @endif

            <form method="get" action="{{ $aksi }}" class="cl-form cl-status-form" data-pmb-status-form>
                <div class="cl-fields cl-fields-inline">
                    <div class="cl-field">
                        <label for="pmb-nomor">{{ __('siakad::siakad.pmb.nomor') }}</label>
                        <input id="pmb-nomor" name="nomor" value="{{ $nomor }}" required maxlength="20" placeholder="PMB{{ now()->year }}-0001" dir="ltr">
                    </div>
                    <div class="cl-field">
                        <label for="pmb-lahir">{{ __('siakad::siakad.pmb.field.tanggal_lahir') }}</label>
                        <input id="pmb-lahir" type="date" name="tanggal_lahir" value="{{ $tanggalLahir }}" required>
                    </div>
                    <div class="cl-field cl-field-action">
                        <button type="submit" class="cl-btn cl-btn-navy">{{ __('siakad::siakad.pmb.check') }}</button>
                    </div>
                </div>
            </form>

            @if ($dicari && $hasil === null)
                <div class="cl-alert cl-alert-error" role="alert" data-pmb-not-found>
                    <p class="cl-alert-title">{{ __('siakad::siakad.pmb.not_found') }}</p>
                </div>
            @elseif ($hasil !== null)
                <section class="cl-result" data-pmb-result="{{ $hasil['status'] }}">
                    <div class="cl-result-head">
                        <p class="cl-wave-label" dir="ltr">{{ $hasil['nomor'] }}</p>
                        <h2>{{ $hasil['nama'] }}</h2>
                    </div>
                    <dl class="cl-result-list">
                        <div><dt>{{ __('siakad::siakad.status') }}</dt><dd><span class="cl-badge cl-badge-{{ $hasil['status'] }}">{{ $hasil['status_label'] }}</span></dd></div>
                        <div><dt>{{ __('siakad::siakad.pmb.gelombang') }}</dt><dd>{{ $hasil['gelombang'] }}</dd></div>
                        <div><dt>{{ __('siakad::siakad.pmb.choices') }}</dt><dd>{{ implode(' · ', $hasil['pilihan']) }}</dd></div>
                        @if ($hasil['prodi_diterima'])<div><dt>{{ __('siakad::siakad.pmb.accepted_in') }}</dt><dd><strong>{{ $hasil['prodi_diterima'] }}</strong></dd></div>@endif
                        @if ($hasil['catatan'])<div class="cl-result-wide"><dt>{{ __('siakad::siakad.pmb.catatan') }}</dt><dd class="cl-pre" dir="auto">{{ $hasil['catatan'] }}</dd></div>@endif
                    </dl>
                    <p class="cl-result-next">{{ $hasil['langkah'] }}</p>
                </section>
            @endif

            <p class="cl-back"><a href="{{ $formulir }}"><span class="cl-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.pmb.back_to_form') }}</a></p>
        </div>
        @include('theme::partials.sidebar')
    </div>
@endsection
