{{-- Pager. $halaman: ke, dari, total, sebelum, berikut. --}}
@if ($halaman['dari'] > 1)
    <nav class="fb-nav" aria-label="{{ __('desa::desa.situs.halaman') }}">
        @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev">← {{ __('desa::desa.situs.sebelumnya') }}</a>@endif
        <span class="fb-meta">{{ __('desa::desa.situs.halaman_ke', ['ke' => $halaman['ke'], 'dari' => $halaman['dari']]) }}</span>
        @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next">{{ __('desa::desa.situs.berikutnya') }} →</a>@endif
    </nav>
@endif
