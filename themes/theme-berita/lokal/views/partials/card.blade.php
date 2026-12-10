{{-- Article card. $a: card data (see README); $gaya: besar | sedang | kecil | daftar. --}}
<article @class(['nw-card', 'nw-card-'.($gaya ?? 'sedang')]) data-artikel="{{ $a['id'] }}" @if ($a['rubrik'] && $a['rubrik']['warna']) style="--nw-rubrik: {{ $a['rubrik']['warna'] }}" @endif>
    @if (($gaya ?? 'sedang') !== 'daftar')
        <a href="{{ $a['url'] }}" class="nw-card-media" tabindex="-1" aria-hidden="true">
            @if ($a['gambar'])<img src="{{ $a['gambar'] }}" alt="" loading="lazy">@else<span class="nw-card-noimg">@include('theme::partials.icon', ['i' => 'image'])</span>@endif
            @if ($a['tipe'] === 'video')<span class="nw-card-type">@include('theme::partials.icon', ['i' => 'play'])</span>@elseif ($a['tipe'] === 'foto')<span class="nw-card-type">@include('theme::partials.icon', ['i' => 'image'])</span>@endif
        </a>
    @endif
    <div class="nw-card-body">
        @if ($a['rubrik'])<a href="{{ $a['rubrik']['url'] }}" class="nw-label">{{ $a['rubrik']['nama'] }}</a>@endif
        <h3 class="nw-card-title"><a href="{{ $a['url'] }}">{{ $a['judul'] }}</a></h3>
        @if (($gaya ?? 'sedang') === 'besar' && $a['ringkasan'])<p class="nw-card-summary">{{ $a['ringkasan'] }}</p>@endif
        <p class="nw-meta">
            @if ($a['penulis'] && ($gaya ?? 'sedang') !== 'kecil'){{ $a['penulis']['nama'] }} · @endif<time datetime="{{ $a['waktu'] }}" title="{{ $a['waktu_label'] }}">{{ $a['waktu_relatif'] }}</time>
            @if ($portal['tampil_dibaca'] && $a['dibaca'] > 0) · @include('theme::partials.icon', ['i' => 'eye']){{ number_format($a['dibaca'], 0, ',', '.') }}@endif
        </p>
    </div>
</article>
