{{-- Fallback profile page (theme contract: theme::pages.profil). Vars: $profil, $wilayah, $jumlah_wilayah — see theme README. --}}
@extends(theme_layout($layout ?? null, 'profil'))

@section('content')
    <h1>{{ __('desa::desa.situs.profil_title', ['jenis' => $desa['jenis_label'], 'nama' => $desa['nama']]) }}</h1>
    @if ($profil['foto_kantor'])<img src="{{ $profil['foto_kantor'] }}" alt="{{ __('desa::desa.profil.foto_kantor') }}">@endif
    @if ($profil['sejarah'])<section data-profil-sejarah><h2>{{ __('desa::desa.profil.sejarah') }}</h2>{{ $profil['sejarah'] }}</section>@endif
    @if ($profil['visi'])<section data-profil-visi><h2>{{ __('desa::desa.profil.visi') }}</h2>{{ $profil['visi'] }}</section>@endif
    @if ($profil['misi'])<section data-profil-misi><h2>{{ __('desa::desa.profil.misi') }}</h2>{{ $profil['misi'] }}</section>@endif
    <section data-profil-geografis>
        <h2>{{ __('desa::desa.profil.section_geografis') }}</h2>
        @if ($profil['luas_wilayah'])<p>{{ __('desa::desa.profil.luas_wilayah') }}: {{ __('desa::desa.situs.hektare', ['luas' => number_format($profil['luas_wilayah'], 2, ',', '.')]) }}</p>@endif
        @if ($profil['batas'])
            <table>@foreach ($profil['batas'] as $arah => $batas)<tr><th>{{ __('desa::desa.profil.batas_'.$arah) }}</th><td>{{ $batas }}</td></tr>@endforeach</table>
        @endif
        @if ($profil['peta'])<iframe src="{{ $profil['peta'] }}" title="{{ __('desa::desa.profil.peta_url') }}" width="100%" height="320" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" data-profil-peta></iframe>@endif
    </section>
    @if ($wilayah)
        <section data-profil-wilayah>
            <h2>{{ __('desa::desa.situs.wilayah_administratif') }}</h2>
            <p class="fb-meta">{{ __('desa::desa.situs.jumlah_wilayah', $jumlah_wilayah) }}</p>
            <table>
                <tr><th>{{ __('desa::desa.wilayah.tingkat_dusun') }}</th><th>{{ __('desa::desa.wilayah.ketua') }}</th><th>RW</th><th>RT</th></tr>
                @foreach ($wilayah as $w)<tr><td>{{ $w['nama'] }}</td><td>{{ $w['ketua'] }}</td><td>{{ $w['rw'] }}</td><td>{{ $w['rt'] }}</td></tr>@endforeach
            </table>
        </section>
    @endif
@endsection
