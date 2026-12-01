@props(['url', 'color' => 'primary', 'align' => 'center'])
@php
    $brand = app(\Digitalku\Core\Branding\BrandStyles::class)->colors();
    $bg = $brand[$color === 'error' || $color === 'red' ? 'danger' : ($color === 'success' || $color === 'green' ? 'success' : 'primary')] ?? $brand['primary'];
    $fg = \Digitalku\Core\Branding\Palette::foreground($bg);
@endphp
<table class="action" align="{{ $align }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $url }}" class="button" target="_blank" rel="noopener" style="background-color: {{ $bg }}; border: 8px solid {{ $bg }}; border-left-width: 18px; border-right-width: 18px; color: {{ $fg }};">{!! $slot !!}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
