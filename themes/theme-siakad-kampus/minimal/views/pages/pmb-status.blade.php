{{-- PMB status check (app contract: $nomor, $tanggalLahir, $dicari, $hasil array|null, $terdaftar, $aksi, $formulir, $tautan). --}}
@extends(theme_layout($layout ?? null, 'pmb'))

@section('content')
    <section class="ed-pagehead">
        <div class="ed-wrap ed-narrow-wide"><div class="ed-pagehead-inner">
            <a href="{{ $formulir }}" class="ed-back"><span class="ed-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.pmb.public_title') }}</a>
            <h1 class="ed-title">{{ __('siakad::siakad.pmb.status_title') }}</h1>
        </div></div>
    </section>

    <section class="ed-section ed-section-tight">
        <div class="ed-wrap ed-narrow-wide">
            @if ($terdaftar)
                <div class="ed-alert ed-alert-success" role="status" data-pmb-registered>
                    <p class="ed-alert-title">{{ __('siakad::siakad.pmb.registered', ['nomor' => $terdaftar]) }}</p>
                    <p>{{ __('siakad::siakad.pmb.registered_help') }}</p>
                </div>
            @endif

            <form method="get" action="{{ $aksi }}" class="ed-form ed-status-form" data-pmb-status-form>
                <div class="ed-fields ed-fields-inline">
                    <div class="ed-field">
                        <label for="pmb-nomor">{{ __('siakad::siakad.pmb.nomor') }}</label>
                        <input id="pmb-nomor" name="nomor" value="{{ $nomor }}" required maxlength="20" placeholder="PMB{{ now()->year }}-0001" dir="ltr">
                    </div>
                    <div class="ed-field">
                        <label for="pmb-lahir">{{ __('siakad::siakad.pmb.field.tanggal_lahir') }}</label>
                        <input id="pmb-lahir" type="date" name="tanggal_lahir" value="{{ $tanggalLahir }}" required>
                    </div>
                    <div class="ed-field ed-field-action">
                        <button type="submit" class="ed-button">{{ __('siakad::siakad.pmb.check') }}</button>
                    </div>
                </div>
            </form>

            @if ($dicari && $hasil === null)
                <div class="ed-alert ed-alert-error" role="alert" data-pmb-not-found>
                    <p class="ed-alert-title">{{ __('siakad::siakad.pmb.not_found') }}</p>
                </div>
            @elseif ($hasil !== null)
                <section class="ed-result" data-pmb-result="{{ $hasil['status'] }}">
                    <header class="ed-result-head">
                        <p class="ed-eyebrow" dir="ltr">{{ $hasil['nomor'] }}</p>
                        <h2>{{ $hasil['nama'] }}</h2>
                    </header>
                    <dl class="ed-result-list">
                        <div><dt class="ed-eyebrow">{{ __('siakad::siakad.status') }}</dt><dd><span class="ed-badge ed-badge-{{ $hasil['status'] }}">{{ $hasil['status_label'] }}</span></dd></div>
                        <div><dt class="ed-eyebrow">{{ __('siakad::siakad.pmb.gelombang') }}</dt><dd>{{ $hasil['gelombang'] }}</dd></div>
                        <div><dt class="ed-eyebrow">{{ __('siakad::siakad.pmb.choices') }}</dt><dd>{{ implode(' · ', $hasil['pilihan']) }}</dd></div>
                        @if ($hasil['prodi_diterima'])<div><dt class="ed-eyebrow">{{ __('siakad::siakad.pmb.accepted_in') }}</dt><dd>{{ $hasil['prodi_diterima'] }}</dd></div>@endif
                        @if ($hasil['catatan'])<div><dt class="ed-eyebrow">{{ __('siakad::siakad.pmb.catatan') }}</dt><dd class="ed-pre" dir="auto">{{ $hasil['catatan'] }}</dd></div>@endif
                    </dl>
                    <p class="ed-result-next">{{ $hasil['langkah'] }}</p>
                </section>
            @endif

            <p class="ed-pmb-back"><a href="{{ $formulir }}" class="ed-textlink"><span class="ed-arrow" aria-hidden="true">←</span> {{ __('siakad::siakad.pmb.back_to_form') }}</a></p>
        </div>
    </section>
@endsection
