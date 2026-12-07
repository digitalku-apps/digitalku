{{-- Ad slot for themes: <x-news::iklan posisi="sidebar" />. Positions: header, sidebar, dalam_artikel, bawah_artikel, beranda_tengah, sticky_bawah. --}}
@props(['posisi'])
{{ app(\App\News\Iklan\Penayang::class)->slot($posisi) }}
