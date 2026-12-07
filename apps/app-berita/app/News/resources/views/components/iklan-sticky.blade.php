{{-- Sticky bottom ad for themes: <x-news::iklan-sticky />. Renders only when an ad runs in "sticky_bawah"; a spacer keeps the
     footer (and its credit) reachable and readers can close the ad. Style with .dk-iklan-sticky / .dk-iklan-sticky-close. --}}
@if (filled($iklan = (string) app(\App\News\Iklan\Penayang::class)->slot('sticky_bawah')))
    <div class="dk-iklan-sticky-spacer" style="block-size:8rem" aria-hidden="true" data-sticky-spacer></div>
    <div class="dk-iklan-sticky" style="position:fixed;inset-inline:0;inset-block-end:0;z-index:40" data-sticky-iklan>{!! $iklan !!}
        <button type="button" class="dk-iklan-sticky-close" onclick="this.parentNode.remove();document.querySelector('[data-sticky-spacer]')?.remove()" aria-label="{{ __('news::news.iklan.situs.tutup') }}">×</button>
    </div>
@endif
