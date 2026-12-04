{{-- Diplomas (A4 landscape, one per page). $lulusan = list of graduated participants. The browser's "Save as PDF" makes the PDF. --}}
@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.wisuda.ijazah_print.'.$k, $r);
    $kampus = setting('kampus.identity.nama') ?: (setting('general.identity.name') ?: config('app.name'));
    $kota = (string) setting('kampus.ijazah.kota', '');
    $ttd = collect([1, 2])->map(fn ($n) => ['jabatan' => (string) setting("kampus.ijazah.ttd{$n}_jabatan", $n === 1 ? 'Rektor' : ''),
        'nama' => (string) setting("kampus.ijazah.ttd{$n}_nama", ''), 'nip' => (string) setting("kampus.ijazah.ttd{$n}_nip", '')])
        ->filter(fn ($s) => $s['jabatan'] !== '' || $s['nama'] !== '')->values();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $t('title') }}{{ count($lulusan) === 1 ? ' — '.$lulusan[0]->mahasiswa?->nim : '' }}</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        body { margin: 0; font: 12pt/1.5 Georgia, 'Times New Roman', serif; color: #111; background: #f3f3f3; }
        .sheet { box-sizing: border-box; inline-size: 297mm; block-size: 210mm; margin: 1rem auto; padding: 16mm 22mm; background: #fff;
                 border: 3mm double #7a5c1e; outline: 1px solid #7a5c1e; outline-offset: -6mm; display: flex; flex-direction: column; page-break-after: always; break-after: page; }
        .sheet:last-of-type { page-break-after: auto; break-after: auto; }
        .top { display: flex; justify-content: space-between; font-size: 9.5pt; color: #444; }
        h1 { margin: 6mm 0 0; text-align: center; font-size: 20pt; letter-spacing: .04em; text-transform: uppercase; }
        h2 { margin: 1mm 0 0; text-align: center; font-size: 26pt; letter-spacing: .3em; color: #7a5c1e; }
        .given { text-align: center; margin: 5mm 0 1mm; }
        .name { text-align: center; font-size: 22pt; font-weight: bold; margin: 0; }
        dl { display: grid; grid-template-columns: 52mm 1fr; gap: 1mm 4mm; margin: 5mm auto 0; inline-size: 170mm; font-size: 11pt; }
        dt { color: #333; } dd { margin: 0; font-weight: bold; }
        .award { text-align: center; margin: 5mm 0 0; }
        .degree { font-weight: bold; }
        .signs { margin-block-start: auto; display: flex; justify-content: space-around; gap: 10mm; text-align: center; font-size: 11pt; }
        .signs .space { block-size: 20mm; }
        .signs .nip { font-size: 9.5pt; }
        .toolbar { text-align: center; padding: .5rem; }
        @media print { body { background: #fff; } .sheet { margin: 0; } .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">{{ __('siakad::siakad.jadwal.print') }}</button></div>
    @foreach ($lulusan as $p)
        @php
            $m = $p->mahasiswa;
            $prodi = $p->prodi;
            $fakultas = $prodi?->fakultas?->getTranslation('nama', app()->getLocale());
            $tanggal = $p->tanggal_yudisium?->translatedFormat('j F Y');
        @endphp
        <section class="sheet" data-siakad-ijazah="{{ $m?->nim }}">
            <div class="top">
                <span>{{ $t('number') }}: {{ $m?->nomor_ijazah ?: '—' }}</span>
                <span>{{ __('siakad::siakad.settings.identity.kode_pt') }}: {{ setting('kampus.identity.kode_pt') ?: '—' }}</span>
            </div>
            <h1>{{ $kampus }}</h1>
            <h2>{{ $t('heading') }}</h2>
            <p class="given">{{ $t('given_to') }}</p>
            <p class="name">{{ $m?->nama }}</p>
            <dl>
                <dt>NIM</dt><dd>{{ $m?->nim }}</dd>
                <dt>{{ $t('born') }}</dt><dd>{{ trim(($m?->tempat_lahir ?? '').', '.($m?->tanggal_lahir?->translatedFormat('j F Y') ?? ''), ', ') ?: '—' }}</dd>
                @if ($fakultas)<dt>{{ $t('faculty') }}</dt><dd>{{ $fakultas }}</dd>@endif
                <dt>{{ $t('program') }}</dt><dd>{{ $prodi?->label() }}</dd>
                <dt>{{ $t('graduated') }}</dt><dd>{{ $tanggal }}{{ $p->nomor_sk ? ' · '.__('siakad::siakad.wisuda.nomor_sk').' '.$p->nomor_sk : '' }}</dd>
                <dt>{{ __('siakad::siakad.wisuda.predikat') }}</dt><dd>IPK {{ $p->ipk }}{{ $p->predikat ? ' · '.__('siakad::siakad.wisuda.predikat_list.'.$p->predikat) : '' }}</dd>
            </dl>
            <p class="award">{{ $t('award') }} <span class="degree">{{ $prodi?->gelar ?: $prodi?->jenjang }}</span>{{ $t('award_end') }}</p>
            <div class="signs">
                @foreach ($ttd as $i => $s)
                    <div>
                        @if ($i === $ttd->count() - 1)<div>{{ $kota !== '' ? $kota.', ' : '' }}{{ $tanggal }}</div>@else<div>&nbsp;</div>@endif
                        <div>{{ $s['jabatan'] }}</div>
                        <div class="space"></div>
                        <div><strong>{{ $s['nama'] ?: '…………………………' }}</strong></div>
                        @if ($s['nip'])<div class="nip">{{ $s['nip'] }}</div>@endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</body>
</html>
