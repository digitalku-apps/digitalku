{{-- Print-friendly timetable: the browser's "Save as PDF" makes the PDF. --}}
@php $j = fn (string $k, array $r = []) => __('siakad::siakad.jadwal.'.$k, $r); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), ['ar'], true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $j('title') }} — {{ $semester?->name() }}</title>
    <style>
        body { font: 11pt/1.4 system-ui, sans-serif; color: #111; margin: 1.5cm; }
        header { border-bottom: 2px solid #111; padding-bottom: .5rem; margin-bottom: 1rem; }
        header h1 { font-size: 14pt; margin: 0; }
        header p { margin: .2rem 0 0; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; text-align: start; vertical-align: top; }
        th { background: #eee; }
        td.time { white-space: nowrap; font-variant-numeric: tabular-nums; }
        .toolbar { margin-bottom: 1rem; }
        @media print { .toolbar { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">{{ $j('print') }}</button></div>
    <header>
        <h1>{{ setting('kampus.identity.nama') ?: (setting('general.identity.name') ?: config('app.name')) }}</h1>
        <p>{{ $j('title') }} · {{ $semester?->name() }}@foreach ($subtitle as $s) · {{ $s }}@endforeach</p>
    </header>
    <table>
        <thead>
            <tr>
                <th>{{ $j('hari') }}</th><th>{{ $j('waktu') }}</th><th>{{ __('siakad::siakad.matakuliah.title') }}</th>
                <th>{{ __('siakad::siakad.kelas.nama') }}</th><th>SKS</th><th>{{ __('siakad::siakad.ruang.title') }}</th><th>{{ __('siakad::siakad.kelas.dosen') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($slots as $slot)
                <tr>
                    <td>{{ __('siakad::siakad.hari.'.$slot->hari) }}</td>
                    <td class="time" dir="ltr">{{ substr($slot->jam_mulai, 0, 5) }}–{{ substr($slot->jam_selesai, 0, 5) }}</td>
                    <td>{{ $slot->kelas?->mataKuliah?->label() }}</td>
                    <td>{{ $slot->kelas?->nama }}</td>
                    <td>{{ $slot->kelas?->mataKuliah?->sks }}</td>
                    <td>{{ $slot->ruang?->kode ?? '—' }}</td>
                    <td>{{ $slot->kelas?->dosen->map->namaLengkap()->implode(', ') }}</td>
                </tr>
            @empty
                <tr><td colspan="7">{{ $j('empty_week') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
