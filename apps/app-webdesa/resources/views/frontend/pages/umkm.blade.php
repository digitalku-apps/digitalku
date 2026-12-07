{{-- Fallback UMKM page (theme contract: theme::pages.umkm). Vars: $umkm (card + alamat, whatsapp, produk: nama, harga, deskripsi, foto, whatsapp). --}}
@extends(theme_layout($layout ?? null, 'umkm'))

@section('content')
    <article data-umkm-detail>
        <div class="fb-meta">{{ $umkm['kategori'] }}</div>
        <h1>{{ $umkm['nama'] }}</h1>
        @if ($umkm['foto'])<img src="{{ $umkm['foto'] }}" alt="" style="max-inline-size:24rem">@endif
        <p class="fb-meta">@if ($umkm['pemilik']){{ __('desa::desa.umkm.pemilik') }}: {{ $umkm['pemilik'] }}@endif @if ($umkm['alamat'])<br>{{ $umkm['alamat'] }}@endif</p>
        @if ($umkm['deskripsi'])<p>{!! nl2br(e($umkm['deskripsi'])) !!}</p>@endif
        @if ($umkm['whatsapp'])<p><a href="{{ $umkm['whatsapp'] }}" target="_blank" rel="noopener" data-umkm-wa>{{ __('desa::desa.situs.hubungi_wa') }}</a></p>@endif
        @if ($umkm['produk'])
            <h2>{{ __('desa::desa.situs.produk') }}</h2>
            <div class="fb-grid" data-umkm-produk>
                @foreach ($umkm['produk'] as $p)
                    <div>@if ($p['foto'])<img src="{{ $p['foto'] }}" alt="" loading="lazy">@endif
                        <strong>{{ $p['nama'] }}</strong>@if ($p['harga'])<br>{{ $p['harga'] }}@endif
                        @if ($p['deskripsi'])<br><span class="fb-meta">{{ $p['deskripsi'] }}</span>@endif
                        @if ($p['whatsapp'])<br><a href="{{ $p['whatsapp'] }}" target="_blank" rel="noopener">{{ __('desa::desa.situs.pesan_wa') }}</a>@endif</div>
                @endforeach
            </div>
        @endif
    </article>
@endsection
