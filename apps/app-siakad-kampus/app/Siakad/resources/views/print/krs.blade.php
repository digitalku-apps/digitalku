{{-- Printable KRS (approved). The browser's "Save as PDF" makes the PDF. --}}
@php $t = fn (string $k, array $r = []) => __('siakad::siakad.krs.'.$k, $r); $m = $krs->mahasiswa; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>KRS {{ $m?->nim }} — {{ $krs->semester?->name() }}</title>
    <style>
        body { font: 11pt/1.4 system-ui, sans-serif; color: #111; margin: 1.5cm; }
        header { border-bottom: 2px solid #111; padding-bottom: .5rem; margin-bottom: 1rem; text-align: center; }
        header h1 { font-size: 14pt; margin: 0; } header h2 { font-size: 12pt; margin: .3rem 0 0; }
        dl { display: grid; grid-template-columns: 9rem 1fr; gap: .15rem .5rem; margin: 0 0 1rem; }
        dt { color: #444; } dd { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; text-align: start; vertical-align: top; }
        th { background: #eee; } td.num { text-align: end; font-variant-numeric: tabular-nums; }
        .sign { margin-top: 2.5rem; display: flex; justify-content: space-between; gap: 2rem; }
        .sign div { width: 45%; } .sign .space { height: 4rem; }
        .toolbar { margin-bottom: 1rem; } @media print { .toolbar { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">{{ __('siakad::siakad.jadwal.print') }}</button></div>
    <header>
        <h1>{{ setting('kampus.identity.nama') ?: (setting('general.identity.name') ?: config('app.name')) }}</h1>
        <h2>{{ $t('print_title') }} · {{ $krs->semester?->name() }}</h2>
    </header>
    <dl>
        <dt>NIM</dt><dd>{{ $m?->nim }}</dd>
        <dt>{{ __('siakad::siakad.mahasiswa.nama') }}</dt><dd>{{ $m?->nama }}</dd>
        <dt>{{ __('siakad::siakad.prodi.title') }}</dt><dd>{{ $m?->prodi?->label() }}</dd>
        <dt>{{ $t('dosen_wali') }}</dt><dd>{{ $krs->dosenWali?->namaLengkap() ?? '—' }}</dd>
        <dt>{{ $t('batas') }}</dt><dd>{{ $krs->batas_sks }} SKS</dd>
    </dl>
    <table>
        <thead><tr><th>No</th><th>{{ __('siakad::siakad.matakuliah.kode') }}</th><th>{{ __('siakad::siakad.matakuliah.title') }}</th><th>{{ __('siakad::siakad.kelas.nama') }}</th><th>SKS</th><th>{{ __('siakad::siakad.kelas.jadwal') }}</th></tr></thead>
        <tbody>
            @foreach ($krs->detail as $i => $d)
                <tr>
                    <td class="num">{{ $i + 1 }}</td><td>{{ $d->mataKuliah?->kode }}</td><td>{{ $d->mataKuliah?->getTranslation('nama', app()->getLocale()) }}</td>
                    <td>{{ $d->kelas?->nama }}</td><td class="num">{{ $d->sks }}</td>
                    <td>{{ $d->kelas?->jadwal->map(fn ($j) => $j->waktu().($j->ruang ? ' · '.$j->ruang->kode : ''))->implode('; ') }}</td>
                </tr>
            @endforeach
            <tr><th colspan="4">{{ $t('total') }}</th><th class="num">{{ $krs->detail->sum('sks') }}</th><th></th></tr>
        </tbody>
    </table>
    <div class="sign">
        <div>{{ $t('dosen_wali') }},<div class="space"></div>{{ $krs->dosenWali?->namaLengkap() ?? '…………………' }}</div>
        <div>{{ __('siakad::siakad.roles.mahasiswa') }},<div class="space"></div>{{ $m?->nama }}</div>
    </div>
    <p style="margin-top:1.5rem;font-size:9pt;color:#555">{{ $t('approved_at', ['at' => $krs->disetujui_at?->translatedFormat('j M Y H:i') ?? '—']) }}</p>
</body>
</html>
