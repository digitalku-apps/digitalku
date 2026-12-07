@if ($halaman && $halaman['dari'] > 1)
    <nav class="wd-pager" aria-label="{{ __('desa::desa.situs.halaman') }}">
        @if ($halaman['sebelum'])<a href="{{ $halaman['sebelum'] }}" rel="prev" class="wd-btn wd-btn-ghost">← {{ __('desa::desa.situs.sebelumnya') }}</a>@endif
        <span class="wd-meta">{{ __('desa::desa.situs.halaman_ke', ['ke' => $halaman['ke'], 'dari' => $halaman['dari']]) }}</span>
        @if ($halaman['berikut'])<a href="{{ $halaman['berikut'] }}" rel="next" class="wd-btn wd-btn-ghost">{{ __('desa::desa.situs.berikutnya') }} →</a>@endif
    </nav>
@endif
