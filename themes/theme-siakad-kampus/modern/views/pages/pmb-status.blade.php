{{-- PMB status check (app contract: $nomor, $tanggalLahir, $dicari, $hasil array|null, $terdaftar, $aksi, $formulir, $tautan). --}}
@extends(theme_layout($layout ?? null, 'pmb'))

@section('content')
    @include('theme::partials.page-head', [
        'narrow' => true,
        'back' => ['url' => $formulir, 'label' => __('siakad::siakad.pmb.public_title')],
        'heading' => __('siakad::siakad.pmb.status_title'),
    ])

    <div class="m-wrap m-narrow m-pmb-status">
        @if ($terdaftar)
            <div class="m-alert m-alert-success" role="status" data-pmb-registered>
                <p class="m-alert-title">{{ __('siakad::siakad.pmb.registered', ['nomor' => $terdaftar]) }}</p>
                <p>{{ __('siakad::siakad.pmb.registered_help') }}</p>
            </div>
        @endif

        <form method="get" action="{{ $aksi }}" class="m-card m-form m-status-form" data-pmb-status-form>
            <div class="m-fields m-fields-inline">
                <div class="m-field">
                    <label for="pmb-nomor">{{ __('siakad::siakad.pmb.nomor') }}</label>
                    <input id="pmb-nomor" name="nomor" value="{{ $nomor }}" required maxlength="20" placeholder="PMB{{ now()->year }}-0001" dir="ltr">
                </div>
                <div class="m-field">
                    <label for="pmb-lahir">{{ __('siakad::siakad.pmb.field.tanggal_lahir') }}</label>
                    <input id="pmb-lahir" type="date" name="tanggal_lahir" value="{{ $tanggalLahir }}" required>
                </div>
                <div class="m-field m-field-action">
                    <button type="submit" class="m-btn m-btn-primary">{{ __('siakad::siakad.pmb.check') }}</button>
                </div>
            </div>
        </form>

        @if ($dicari && $hasil === null)
            <div class="m-alert m-alert-error" role="alert" data-pmb-not-found>
                <p class="m-alert-title">{{ __('siakad::siakad.pmb.not_found') }}</p>
            </div>
        @elseif ($hasil !== null)
            <section class="m-card m-result" data-pmb-result="{{ $hasil['status'] }}">
                <div class="m-result-head">
                    <span class="m-result-avatar" aria-hidden="true">{{ mb_substr($hasil['nama'], 0, 1) }}</span>
                    <div>
                        <p class="m-eyebrow" dir="ltr">{{ $hasil['nomor'] }}</p>
                        <h2>{{ $hasil['nama'] }}</h2>
                    </div>
                </div>
                <dl class="m-result-list">
                    <div><dt>{{ __('siakad::siakad.status') }}</dt><dd><span class="m-badge m-badge-{{ $hasil['status'] }}">{{ $hasil['status_label'] }}</span></dd></div>
                    <div><dt>{{ __('siakad::siakad.pmb.gelombang') }}</dt><dd>{{ $hasil['gelombang'] }}</dd></div>
                    <div class="m-result-wide"><dt>{{ __('siakad::siakad.pmb.choices') }}</dt><dd>{{ implode(' · ', $hasil['pilihan']) }}</dd></div>
                    @if ($hasil['prodi_diterima'])<div class="m-result-wide"><dt>{{ __('siakad::siakad.pmb.accepted_in') }}</dt><dd>{{ $hasil['prodi_diterima'] }}</dd></div>@endif
                    @if ($hasil['catatan'])<div class="m-result-wide"><dt>{{ __('siakad::siakad.pmb.catatan') }}</dt><dd class="m-pre" dir="auto">{{ $hasil['catatan'] }}</dd></div>@endif
                </dl>
                <p class="m-result-next">{{ $hasil['langkah'] }}</p>
            </section>
        @endif

        <p class="m-pmb-back"><a href="{{ $formulir }}" class="m-btn m-btn-soft"><span class="m-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.pmb.back_to_form') }}</a></p>
    </div>
@endsection
