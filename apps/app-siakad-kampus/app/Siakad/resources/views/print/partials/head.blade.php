<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font: 11pt/1.4 system-ui, sans-serif; color: #111; margin: 1.5cm; }
        header { border-bottom: 2px solid #111; padding-bottom: .5rem; margin-bottom: 1rem; text-align: center; }
        header h1 { font-size: 14pt; margin: 0; } header h2 { font-size: 12pt; margin: .3rem 0 0; }
        dl { display: grid; grid-template-columns: 9rem 1fr; gap: .15rem .5rem; margin: 0 0 1rem; } dt { color: #444; } dd { margin: 0; }
        table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #999; padding: 4px 6px; text-align: start; vertical-align: top; }
        th { background: #eee; } td.num { text-align: end; font-variant-numeric: tabular-nums; }
        .toolbar { margin-bottom: 1rem; } @media print { .toolbar { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="toolbar"><button onclick="window.print()">{{ __('siakad::siakad.jadwal.print') }}</button></div>
