{{-- Fallback PMB status page (theme contract: theme::pages.pmb-status). Vars: $nomor, $tanggalLahir, $dicari, $hasil (array|null), $terdaftar, $aksi, $formulir. --}}
@extends(theme_layout($layout ?? null, 'pmb'))

@section('content')
    <h1>{{ __('siakad::siakad.pmb.status_title') }}</h1>

    @if ($terdaftar)
        <div role="status" data-pmb-registered>
            <p><strong>{{ __('siakad::siakad.pmb.registered', ['nomor' => $terdaftar]) }}</strong></p>
            <p>{{ __('siakad::siakad.pmb.registered_help') }}</p>
        </div>
    @endif

    <form method="get" action="{{ $aksi }}" data-pmb-status-form>
        <p><label>{{ __('siakad::siakad.pmb.nomor') }}<br><input name="nomor" value="{{ $nomor }}" required maxlength="20" placeholder="PMB{{ now()->year }}-0001"></label></p>
        <p><label>{{ __('siakad::siakad.pmb.field.tanggal_lahir') }}<br><input type="date" name="tanggal_lahir" value="{{ $tanggalLahir }}" required></label></p>
        <p><button type="submit">{{ __('siakad::siakad.pmb.check') }}</button></p>
    </form>

    @if ($dicari && $hasil === null)
        <p role="alert" data-pmb-not-found>{{ __('siakad::siakad.pmb.not_found') }}</p>
    @elseif ($hasil !== null)
        <section data-pmb-result="{{ $hasil['status'] }}">
            <h2>{{ $hasil['nama'] }} · {{ $hasil['nomor'] }}</h2>
            <dl>
                <dt>{{ __('siakad::siakad.status') }}</dt><dd><strong>{{ $hasil['status_label'] }}</strong></dd>
                <dt>{{ __('siakad::siakad.pmb.gelombang') }}</dt><dd>{{ $hasil['gelombang'] }}</dd>
                <dt>{{ __('siakad::siakad.pmb.choices') }}</dt><dd>{{ implode(' · ', $hasil['pilihan']) }}</dd>
                @if ($hasil['prodi_diterima'])<dt>{{ __('siakad::siakad.pmb.accepted_in') }}</dt><dd>{{ $hasil['prodi_diterima'] }}</dd>@endif
                @if ($hasil['catatan'])<dt>{{ __('siakad::siakad.pmb.catatan') }}</dt><dd style="white-space: pre-line">{{ $hasil['catatan'] }}</dd>@endif
            </dl>
            <p>{{ $hasil['langkah'] }}</p>
        </section>
    @endif

    <p><a href="{{ $formulir }}">{{ __('siakad::siakad.pmb.back_to_form') }}</a></p>
@endsection
