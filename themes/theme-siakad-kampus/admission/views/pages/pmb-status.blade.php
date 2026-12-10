{{-- PMB status check (app contract: $nomor, $tanggalLahir, $dicari, $hasil array|null, $terdaftar, $aksi, $formulir, $tautan). --}}
@extends(theme_layout($layout ?? null, 'pmb'))

@section('content')
    @include('theme::partials.page-head', [
        'narrow' => true,
        'back' => ['url' => $formulir, 'label' => __('siakad::siakad.pmb.public_title')],
        'heading' => __('siakad::siakad.pmb.status_title'),
    ])

    <div class="ad-wrap ad-narrow ad-pmb-status">
        @if ($terdaftar)
            <div class="ad-alert ad-alert-success" role="status" data-pmb-registered>
                <p class="ad-alert-title">{{ __('siakad::siakad.pmb.registered', ['nomor' => $terdaftar]) }}</p>
                <p>{{ __('siakad::siakad.pmb.registered_help') }}</p>
            </div>
        @endif

        <form method="get" action="{{ $aksi }}" class="ad-card ad-form ad-status-form" data-pmb-status-form>
            <div class="ad-fields ad-fields-inline">
                <div class="ad-field">
                    <label for="pmb-nomor">{{ __('siakad::siakad.pmb.nomor') }}</label>
                    <input id="pmb-nomor" name="nomor" value="{{ $nomor }}" required maxlength="20" placeholder="PMB{{ now()->year }}-0001" dir="ltr">
                </div>
                <div class="ad-field">
                    <label for="pmb-lahir">{{ __('siakad::siakad.pmb.field.tanggal_lahir') }}</label>
                    <input id="pmb-lahir" type="date" name="tanggal_lahir" value="{{ $tanggalLahir }}" required>
                </div>
                <div class="ad-field ad-field-action">
                    <button type="submit" class="ad-btn ad-btn-primary">{{ __('siakad::siakad.pmb.check') }}</button>
                </div>
            </div>
        </form>

        @if ($dicari && $hasil === null)
            <div class="ad-alert ad-alert-error" role="alert" data-pmb-not-found>
                <p class="ad-alert-title">{{ __('siakad::siakad.pmb.not_found') }}</p>
            </div>
        @elseif ($hasil !== null)
            <section class="ad-card ad-result" data-pmb-result="{{ $hasil['status'] }}">
                <div class="ad-result-head">
                    <span class="ad-result-avatar" aria-hidden="true">{{ mb_substr($hasil['nama'], 0, 1) }}</span>
                    <div>
                        <p class="ad-eyebrow" dir="ltr">{{ $hasil['nomor'] }}</p>
                        <h2>{{ $hasil['nama'] }}</h2>
                    </div>
                </div>
                <dl class="ad-result-list">
                    <div><dt>{{ __('siakad::siakad.status') }}</dt><dd><span class="ad-badge ad-badge-{{ $hasil['status'] }}">{{ $hasil['status_label'] }}</span></dd></div>
                    <div><dt>{{ __('siakad::siakad.pmb.gelombang') }}</dt><dd>{{ $hasil['gelombang'] }}</dd></div>
                    <div class="ad-result-wide"><dt>{{ __('siakad::siakad.pmb.choices') }}</dt><dd>{{ implode(' · ', $hasil['pilihan']) }}</dd></div>
                    @if ($hasil['prodi_diterima'])<div class="ad-result-wide"><dt>{{ __('siakad::siakad.pmb.accepted_in') }}</dt><dd>{{ $hasil['prodi_diterima'] }}</dd></div>@endif
                    @if ($hasil['catatan'])<div class="ad-result-wide"><dt>{{ __('siakad::siakad.pmb.catatan') }}</dt><dd class="ad-pre" dir="auto">{{ $hasil['catatan'] }}</dd></div>@endif
                </dl>
                <p class="ad-result-next">{{ $hasil['langkah'] }}</p>
            </section>
        @endif

        <p class="ad-pmb-back"><a href="{{ $formulir }}" class="ad-btn ad-btn-soft"><span class="ad-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.pmb.back_to_form') }}</a></p>
    </div>
@endsection
